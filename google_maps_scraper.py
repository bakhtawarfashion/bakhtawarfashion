"""
Google Business Lead Scraper
A high-performance, modular scraper for Google Maps business listings
with AI-powered lead enrichment using Gemini API.
"""

import asyncio
import csv
import random
import re
import time
from dataclasses import dataclass, field
from typing import Optional, List, Dict
from pathlib import Path

import aiohttp
from fake_useragent import UserAgent
from playwright.async_api import async_playwright, Page, BrowserContext
import google.generativeai as genai

# ============================================================================
# CONFIGURATION
# ============================================================================

@dataclass
class Config:
    """Centralized configuration for the scraper."""
    
    # Search parameters
    search_query: str = "Lawyers in Lahore"
    max_results: int = 50
    
    # Timing (in milliseconds)
    min_delay: int = 1000
    max_delay: int = 3000
    scroll_pause: int = 2000
    request_timeout: int = 10
    
    # Scroll settings
    max_scroll_attempts: int = 20
    
    # API Configuration
    gemini_api_key: str = ""  # Set via environment variable or here
    gemini_model: str = "gemini-1.5-flash"
    
    # Output
    output_file: str = "leads_output.csv"
    
    # Proxy Configuration (Optional)
    # Uncomment and configure if using proxies
    # proxy_server: str = "http://proxy.example.com:8080"
    # proxy_username: str = "username"
    # proxy_password: str = "password"
    use_proxy: bool = False
    
    @property
    def proxy_config(self) -> Optional[Dict]:
        """Return proxy configuration if enabled."""
        if not self.use_proxy:
            return None
        return {
            "server": getattr(self, 'proxy_server', ''),
            "username": getattr(self, 'proxy_username', ''),
            "password": getattr(self, 'proxy_password', '')
        }


# ============================================================================
# DATA MODELS
# ============================================================================

@dataclass
class BusinessLead:
    """Represents a scraped business lead."""
    name: str
    phone: str
    website_url: str
    website_presence: str  # "Yes" or "No"
    website_status: str = "N/A"  # "Active", "Expired", "N/A"
    lead_quality: str = "Unknown"  # "High", "Medium", "Low"
    generated_pitch: str = ""


# ============================================================================
# UTILITY FUNCTIONS
# ============================================================================

class RandomDelays:
    """Generate human-like random delays."""
    
    def __init__(self, min_ms: int = 1000, max_ms: int = 3000):
        self.min_ms = min_ms
        self.max_ms = max_ms
    
    async def wait(self):
        """Wait for a random duration."""
        delay = random.uniform(self.min_ms, self.max_ms) / 1000
        await asyncio.sleep(delay)
    
    def get_user_agent(self) -> str:
        """Get a random user agent."""
        ua = UserAgent()
        return ua.random


async def human_like_scroll(page: Page, config: Config):
    """Perform human-like scrolling on the page."""
    delays = RandomDelays(config.min_delay, config.max_delay)
    
    for _ in range(config.max_scroll_attempts):
        # Scroll down with random increment
        scroll_height = random.randint(500, 1500)
        await page.evaluate(f"window.scrollBy(0, {scroll_height})")
        
        # Wait with random delay
        await delays.wait()
        
        # Check if we've reached the bottom
        reached_bottom = await page.evaluate("""
            () => {
                const scrollTop = document.documentElement.scrollTop || document.body.scrollTop;
                const scrollHeight = document.documentElement.scrollHeight || document.body.scrollHeight;
                const clientHeight = document.documentElement.clientHeight;
                return scrollTop + clientHeight >= scrollHeight - 100;
            }
        """)
        
        if reached_bottom:
            break


# ============================================================================
# SCRAPER ENGINE
# ============================================================================

class GoogleMapsScraper:
    """Main scraper engine using Playwright."""
    
    def __init__(self, config: Config):
        self.config = config
        self.delays = RandomDelays(config.min_delay, config.max_delay)
        self.base_url = "https://www.google.com/maps"
    
    async def search_businesses(self, page: Page, query: str):
        """Search for businesses on Google Maps."""
        await page.goto(self.base_url)
        await self.delays.wait()
        
        # Handle cookie consent if present
        try:
            await page.click('button[id="L2Dwp"]', timeout=3000)
        except:
            pass
        
        # Find search input and enter query
        search_input = await page.wait_for_selector('input[id="searchboxinput"]', timeout=10000)
        await search_input.fill(query)
        await self.delays.wait()
        
        # Press Enter to search
        await page.keyboard.press("Enter")
        
        # Wait for results to load
        await page.wait_for_selector('div[role="feed"]', timeout=15000)
        await self.delays.wait()
    
    async def extract_business_listings(self, page: Page) -> List[Dict]:
        """Extract business listings from the sidebar."""
        businesses = []
        
        # Wait for feed to be available
        try:
            feed = await page.wait_for_selector('div[role="feed"]', timeout=5000)
        except:
            return businesses
        
        # Get all business items
        business_elements = await page.query_selector_all('a[aria-label][href*="/maps/place/"]')
        
        for element in business_elements[:self.config.max_results]:
            try:
                # Extract business name from aria-label
                aria_label = await element.get_attribute("aria-label")
                if not aria_label:
                    continue
                
                # Parse the aria-label for business info
                # Format: "Business Name, rating, reviews, category, address, phone, website"
                parts = aria_label.split(", ")
                
                if len(parts) < 1:
                    continue
                
                business_name = parts[0].strip()
                
                # Try to extract phone number
                phone = ""
                for part in parts:
                    if re.match(r'[\+\(]?[0-9]{1,4}[\)\-\s]?[\d\-]{6,12}', part):
                        phone = part.strip()
                        break
                
                # Check for website presence by looking at the element's parent structure
                # We'll need to click on each business to get detailed info
                businesses.append({
                    "name": business_name,
                    "phone": phone,
                    "element": element
                })
                
            except Exception as e:
                print(f"Error extracting business: {e}")
                continue
        
        return businesses
    
    async def get_business_details(self, page: Page, business_element) -> Optional[BusinessLead]:
        """Click on a business and extract detailed information."""
        try:
            # Click on the business listing
            await business_element.click()
            await self.delays.wait()
            
            # Wait for the details panel to open
            await page.wait_for_selector('div[role="dialog"]', timeout=5000)
            
            # Extract business name
            name_selector = await page.query_selector('h1.DUwDvf.lfPIob')
            name = await name_selector.inner_text() if name_selector else "Unknown"
            
            # Extract phone number
            phone = ""
            phone_selectors = [
                'button[data-item-id="phone"]',
                'span[data-item-id="phone"]',
                '[aria-label*="Phone"]'
            ]
            for selector in phone_selectors:
                phone_elem = await page.query_selector(selector)
                if phone_elem:
                    phone = await phone_elem.get_attribute("aria-label") or await phone_elem.inner_text()
                    phone = phone.replace("Phone: ", "").strip()
                    break
            
            # Check for website button
            website_url = ""
            website_presence = "No"
            
            website_button = await page.query_selector('a[data-item-id="authority"]')
            if website_button:
                website_url = await website_button.get_attribute("href")
                if website_url:
                    website_presence = "Yes"
            
            return BusinessLead(
                name=name,
                phone=phone,
                website_url=website_url,
                website_presence=website_presence
            )
            
        except Exception as e:
            print(f"Error getting business details: {e}")
            return None
    
    async def scrape(self) -> List[BusinessLead]:
        """Main scraping method."""
        leads = []
        
        async with async_playwright() as p:
            # Launch browser
            browser_args = {
                "headless": True,
                "args": [
                    "--disable-blink-features=AutomationControlled",
                    "--no-sandbox",
                    "--disable-dev-shm-usage"
                ]
            }
            
            # Add proxy if configured
            if self.config.proxy_config:
                browser_args["proxy"] = self.config.proxy_config
            
            browser = await p.chromium.launch(**browser_args)
            
            # Create context with random user agent
            context = await browser.new_context(
                user_agent=self.delays.get_user_agent(),
                viewport={"width": 1920, "height": 1080}
            )
            
            page = await context.new_page()
            
            try:
                # Search for businesses
                print(f"Searching for: {self.config.search_query}")
                await self.search_businesses(page, self.config.search_query)
                
                # Perform infinite scroll to load more results
                print("Scrolling to load more results...")
                await human_like_scroll(page, self.config)
                
                # Extract initial listings
                print("Extracting business listings...")
                listings = await self.extract_business_listings(page)
                
                # Get detailed info for each business
                processed_count = 0
                for listing in listings:
                    if processed_count >= self.config.max_results:
                        break
                    
                    print(f"Processing: {listing['name']}")
                    lead = await self.get_business_details(page, listing['element'])
                    
                    if lead:
                        leads.append(lead)
                        processed_count += 1
                    
                    # Random delay between requests
                    await self.delays.wait()
                
            finally:
                await browser.close()
        
        return leads


# ============================================================================
# WEBSITE VALIDATION MODULE
# ============================================================================

class WebsiteValidator:
    """Validates website URLs asynchronously."""
    
    def __init__(self, timeout: int = 10):
        self.timeout = timeout
        self.expired_codes = {404, 502, 503}
    
    async def check_website(self, session: aiohttp.ClientSession, url: str) -> str:
        """Check if a website is active or expired."""
        if not url:
            return "N/A"
        
        try:
            async with session.get(url, timeout=aiohttp.ClientTimeout(total=self.timeout)) as response:
                if response.status in self.expired_codes:
                    return "Expired"
                elif 200 <= response.status < 400:
                    return "Active"
                else:
                    return "Expired"
        except asyncio.TimeoutError:
            return "Expired"
        except aiohttp.ClientError:
            return "Expired"
        except Exception:
            return "Expired"
    
    async def validate_websites(self, leads: List[BusinessLead]) -> List[BusinessLead]:
        """Validate websites for all leads with website presence."""
        async with aiohttp.ClientSession() as session:
            tasks = []
            for lead in leads:
                if lead.website_presence == "Yes":
                    task = self.check_website(session, lead.website_url)
                    tasks.append(task)
                else:
                    tasks.append(asyncio.coroutine(lambda: "N/A")())
            
            results = await asyncio.gather(*tasks, return_exceptions=True)
            
            for i, lead in enumerate(leads):
                if isinstance(results[i], Exception):
                    lead.website_status = "Expired"
                else:
                    lead.website_status = results[i]
        
        return leads


# ============================================================================
# GEMINI AI ENRICHMENT MODULE
# ============================================================================

class GeminiEnricher:
    """Enriches leads using Gemini AI."""
    
    def __init__(self, api_key: str, model_name: str = "gemini-1.5-flash"):
        self.api_key = api_key
        self.model_name = model_name
        genai.configure(api_key=api_key)
        self.model = genai.GenerativeModel(model_name)
    
    def generate_pitch(self, business_name: str, website_presence: str, 
                      website_status: str) -> str:
        """Generate a personalized sales pitch using Gemini."""
        
        prompt = f"""
You are a professional web development consultant. Generate a concise, personalized 
sales pitch (max 2 sentences) for web development services targeting this business:

Business Name: {business_name}
Website Status: {'Has no website' if website_presence == 'No' else f'Website is {website_status}'}

Make it professional, friendly, and focused on how web development can help their business.
Do not include any markdown formatting or quotes. Just the pitch text.
"""
        
        try:
            response = self.model.generate_content(prompt)
            return response.text.strip()
        except Exception as e:
            return f"Unable to generate pitch: {str(e)}"
    
    def categorize_lead_quality(self, website_presence: str, 
                               website_status: str) -> str:
        """Categorize lead quality based on website status."""
        if website_presence == "No":
            return "High"  # No website = high priority lead
        elif website_status == "Expired":
            return "High"  # Expired website = high priority lead
        elif website_status == "Active":
            return "Low"  # Active website = lower priority
        else:
            return "Medium"
    
    async def enrich_leads(self, leads: List[BusinessLead]) -> List[BusinessLead]:
        """Enrich all leads with AI-generated pitches and quality scores."""
        for lead in leads:
            # Categorize lead quality
            lead.lead_quality = self.categorize_lead_quality(
                lead.website_presence, 
                lead.website_status
            )
            
            # Generate pitch
            lead.generated_pitch = self.generate_pitch(
                lead.name,
                lead.website_presence,
                lead.website_status
            )
            
            # Small delay to avoid rate limiting
            await asyncio.sleep(0.5)
        
        return leads


# ============================================================================
# OUTPUT HANDLER
# ============================================================================

class CSVExporter:
    """Exports leads to CSV format."""
    
    def __init__(self, output_path: str):
        self.output_path = output_path
    
    def export(self, leads: List[BusinessLead]):
        """Export leads to CSV file."""
        fieldnames = [
            "Business Name",
            "Phone",
            "Website_Presence",
            "Website_Status",
            "Lead Quality",
            "Generated Pitch"
        ]
        
        with open(self.output_path, 'w', newline='', encoding='utf-8') as csvfile:
            writer = csv.DictWriter(csvfile, fieldnames=fieldnames)
            writer.writeheader()
            
            for lead in leads:
                writer.writerow({
                    "Business Name": lead.name,
                    "Phone": lead.phone,
                    "Website_Presence": lead.website_presence,
                    "Website_Status": lead.website_status,
                    "Lead Quality": lead.lead_quality,
                    "Generated Pitch": lead.generated_pitch
                })
        
        print(f"\n✓ Exported {len(leads)} leads to {self.output_path}")


# ============================================================================
# MAIN EXECUTION
# ============================================================================

async def main():
    """Main execution function."""
    
    # Initialize configuration
    config = Config(
        search_query="Lawyers in Lahore",  # Change this to your target query
        max_results=20,
        gemini_api_key="YOUR_GEMINI_API_KEY_HERE",  # Replace with your API key
        output_file="leads_output.csv"
    )
    
    print("=" * 60)
    print("Google Business Lead Scraper")
    print("=" * 60)
    print(f"Query: {config.search_query}")
    print(f"Max Results: {config.max_results}")
    print("=" * 60)
    
    # Step 1: Scrape businesses from Google Maps
    print("\n[1/4] Scraping Google Maps...")
    scraper = GoogleMapsScraper(config)
    leads = await scraper.scrape()
    print(f"Found {len(leads)} businesses")
    
    if not leads:
        print("No leads found. Exiting.")
        return
    
    # Step 2: Validate websites
    print("\n[2/4] Validating websites...")
    validator = WebsiteValidator(timeout=config.request_timeout)
    leads = await validator.validate_websites(leads)
    
    # Step 3: Enrich with Gemini AI
    print("\n[3/4] Generating AI pitches...")
    if config.gemini_api_key and config.gemini_api_key != "YOUR_GEMINI_API_KEY_HERE":
        enricher = GeminiEnricher(
            api_key=config.gemini_api_key,
            model_name=config.gemini_model
        )
        leads = await enricher.enrich_leads(leads)
    else:
        print("⚠ Skipping AI enrichment: No valid Gemini API key provided")
        for lead in leads:
            lead.lead_quality = enricher.categorize_lead_quality(
                lead.website_presence, lead.website_status
            ) if 'enricher' in locals() else "Unknown"
            lead.generated_pitch = "API key required"
    
    # Step 4: Export to CSV
    print("\n[4/4] Exporting results...")
    exporter = CSVExporter(config.output_file)
    exporter.export(leads)
    
    # Summary
    print("\n" + "=" * 60)
    print("SUMMARY")
    print("=" * 60)
    high_quality = sum(1 for l in leads if l.lead_quality == "High")
    medium_quality = sum(1 for l in leads if l.lead_quality == "Medium")
    low_quality = sum(1 for l in leads if l.lead_quality == "Low")
    print(f"Total Leads: {len(leads)}")
    print(f"High Quality: {high_quality}")
    print(f"Medium Quality: {medium_quality}")
    print(f"Low Quality: {low_quality}")
    print("=" * 60)


if __name__ == "__main__":
    asyncio.run(main())
