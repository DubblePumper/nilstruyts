"""Exercise the local seeded portfolio, with and without JavaScript."""

from playwright.sync_api import Browser, expect, sync_playwright


def check_portfolio(browser: Browser, javascript: bool) -> None:
    page = browser.new_page(
        viewport={"width": 390, "height": 844},
        java_script_enabled=javascript,
        reduced_motion="reduce",
    )
    errors = []
    page.on("pageerror", lambda exc: errors.append(str(exc)))
    page.on("console", lambda msg: errors.append(msg.text) if msg.type == "error" else None)
    page.goto("http://127.0.0.1:8080/", wait_until="networkidle")
    expect(page.locator("h1")).to_be_visible()

    if javascript:
        menu = page.locator(".menu-button")
        menu.press("Enter")
        expect(page.locator("#navigation")).to_be_visible()
        page.keyboard.press("Escape")
        expect(menu).to_be_focused()
        frames = page.locator(".strip button")
        frames.first.press("ArrowLeft")
        expect(frames.last).to_have_attribute("aria-pressed", "true")
        page.keyboard.press("ArrowRight")
        expect(frames.first).to_be_focused()
        menu.press("Enter")

    page.get_by_role("link", name="Portfolio", exact=True).press("Enter")
    page.get_by_role("link", name="Documentaire", exact=True).press("Enter")
    expect(page.locator(".work")).to_have_count(1)
    expect(page.locator(".work h3")).to_have_text("Rode Kruis Ninove")
    page.locator(".work").press("Enter")
    page.wait_for_url("**/projecten/rode-kruis-ninove")
    page.locator(".next-work").click()
    page.wait_for_url("**/projecten/filmopleiding")
    page.locator(".back").click()
    page.locator("#diensten summary").nth(1).press("Enter")
    expect(page.locator("#diensten details").nth(1).locator("p")).to_be_visible()
    page.locator(".contact-link").click()
    page.wait_for_url("**/#contact")
    expect(page.locator("#message")).to_be_visible()

    for width in [320, 360, 375, 430, 640, 768, 811, 920, 1024, 1330, 1920]:
        page.set_viewport_size({"width": width, "height": 820})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
    assert not errors, errors
    page.close()


if __name__ == "__main__":
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        for enabled in (True, False):
            check_portfolio(browser, enabled)
        browser.close()
        print("OK: portfolio, filters, toetsenbord en schermbreedtes met en zonder JavaScript.")
