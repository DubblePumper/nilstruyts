"""Exercise a local portfolio with an MP4 showreel. Use a clip over 20s to test the cutoff."""

from playwright.sync_api import Page, expect, sync_playwright


def check_showreel(page: Page) -> None:
    preview = page.locator("[data-preview]")
    toggle = page.locator("[data-toggle-preview]")
    showreel = page.locator("[data-open-showreel]")
    expect(showreel).to_be_visible()
    expect(preview).to_have_js_property("muted", True)
    page.wait_for_function('document.querySelector("[data-preview]").currentTime > 0')
    duration = preview.evaluate("v => v.duration")
    assert duration >= 2, "Use an MP4 of at least two seconds"

    for _ in range(2):
        preview.evaluate("v => v.currentTime = Math.min(20, v.duration) - 0.5")
        page.wait_for_function("""() => {
            const v = document.querySelector("[data-preview]");
            return !v.paused && !v.seeking && v.currentTime > 0 && v.currentTime < 1;
        }""")

    showreel.press("Enter")
    expect(preview).to_have_js_property("paused", True)
    expect(page.locator("#showreel video")).to_have_js_property("paused", False)
    page.locator("[data-close-showreel]").press("Enter")
    expect(showreel).to_be_focused()
    expect(preview).to_have_js_property("paused", False)

    toggle.press("Enter")
    expect(toggle).to_have_accessible_name("Voorbeeld afspelen")
    expect(preview).to_have_js_property("paused", True)
    showreel.press("Enter")
    page.locator("[data-close-showreel]").press("Enter")
    expect(showreel).to_be_focused()
    expect(preview).to_have_js_property("paused", True)

    page.emulate_media(reduced_motion="reduce")
    page.reload()
    expect(toggle).to_have_accessible_name("Voorbeeld afspelen")
    assert preview.get_attribute("src") is None
    toggle.press("Enter")
    expect(toggle).to_have_accessible_name("Voorbeeld pauzeren")
    expect(preview).to_have_js_property("paused", False)


if __name__ == "__main__":
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        page = browser.new_page(reduced_motion="no-preference")
        page.set_default_timeout(5000)
        page.route("https://**", lambda route: route.abort())
        page.goto("http://127.0.0.1:8080/")
        check_showreel(page)
        browser.close()
        print("OK: herhalende videobanner, pauzeren, volledige showreel en verminderde beweging.")
