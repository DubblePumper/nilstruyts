"""Exercise the local seeded portfolio, with and without JavaScript."""

from playwright.sync_api import Browser, expect, sync_playwright


def check_analytics(browser: Browser) -> None:
    page = browser.new_page(viewport={"width": 320, "height": 640}, reduced_motion="reduce")
    scripts = []

    def mock_google(route):
        scripts.append(route.request.url)
        route.fulfill(content_type="application/javascript", body="window.tagLoaded = true")

    page.route("https://www.googletagmanager.com/**", mock_google)
    home = "http://127.0.0.1:8080/"
    page.goto(home)
    banner = page.locator("#cookie-choice")
    preferences = page.get_by_role("button", name="Cookievoorkeuren")
    refuse = banner.get_by_role("button", name="Weigeren")
    accept = banner.get_by_role("button", name="Toestaan")
    expect(banner).to_be_visible()
    expect(accept).to_be_in_viewport()
    expect(refuse).to_be_in_viewport()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    refuse.press("Enter")
    page.reload()
    expect(banner).to_be_hidden()
    assert not scripts and page.evaluate("window.dataLayer === undefined")
    preferences.press("Enter")
    expect(refuse).to_be_focused()
    page.keyboard.press("Escape")
    expect(preferences).to_be_focused()
    preferences.press("Enter")
    accept.press("Enter")
    page.wait_for_function("window.tagLoaded")
    assert scripts == ["https://www.googletagmanager.com/gtm.js?id=GTM-MNQJRGNT"]
    assert page.evaluate("dataLayer.filter(item => item[0] === 'js' && item[1] instanceof Date).length") == 1
    assert page.evaluate("dataLayer[0][2].ad_storage") == "denied"
    assert page.evaluate("dataLayer[1][1].cookie_flags") == "SameSite=Lax"
    preferences.press("Enter")
    accept.press("Enter")
    assert len(scripts) == 1
    page.goto(home + "privacy")
    page.wait_for_function("window.tagLoaded")
    expect(banner).to_be_hidden()
    assert len(scripts) == 2
    page.evaluate("document.cookie = '_ga=example; path=/'; document.cookie = '_ga_5N7Z5SYHG4=example; path=/'")
    preferences.press("Enter")
    refuse.press("Enter")
    expect(preferences).to_be_focused()
    assert page.evaluate("window['ga-disable-G-5N7Z5SYHG4'] && dataLayer.at(-1)[2].analytics_storage === 'denied'")
    assert not any(c["name"].startswith("_ga") for c in page.context.cookies())
    page.goto(home)
    expect(banner).to_be_hidden()
    assert len(scripts) == 2
    page.close()


def check_portfolio(browser: Browser, javascript: bool) -> None:
    page = browser.new_page(
        viewport={"width": 390, "height": 844},
        has_touch=True,
        java_script_enabled=javascript,
        reduced_motion="reduce",
    )
    errors = []
    page.on("pageerror", lambda exc: errors.append(str(exc)))
    page.on("console", lambda msg: errors.append(msg.text) if msg.type == "error" else None)
    page.goto("http://127.0.0.1:8080/", wait_until="networkidle")
    expect(page.locator("h1")).to_be_visible()

    expect(page.locator(".hero .kicker")).to_be_visible()
    expect(page.locator(".hero .kicker")).to_have_text("Foto • Video • Montage • Liveproductie")
    expect(page).to_have_title("Nils Truyts Foto/Videografie")
    expect(page.locator(".filters a")).to_have_text(["Alles", "Fotografie", "Camerawerk", "Videomontage", "Liveproductie"])
    expect(page.locator("#diensten summary").first).to_have_text("Fotografie")
    expect(page.locator("#diensten details").first.locator("p")).to_be_visible()
    expect(page.locator("#service_id option").nth(1)).to_have_text("Fotografie")
    expect(page.locator("h1")).to_have_text("Verhalen in beweging.")
    periods = page.locator("h1 .period, h2 .period")
    expect(periods).to_have_count(5)
    for period in periods.all():
        expect(period).to_have_css("color", "rgb(86, 181, 255)")
    expect(page.locator("h1")).to_have_css("color", "rgb(255, 255, 255)")
    expect(page.locator(".hero .pill")).to_have_attribute("href", "#portfolio")
    if javascript:
        page.locator("#cookie-choice").get_by_role("button", name="Weigeren").click()
    else:
        expect(page.locator("#cookie-choice, footer button")).to_have_count(2)
        expect(page.locator("#cookie-choice")).to_be_hidden()
        expect(page.locator("footer button")).to_be_hidden()
    for location in ["#contact", "footer"]:
        links = page.locator(location + " .social-links a")
        expect(links).to_have_count(3)
        expect(page.locator(location).get_by_role("link", name="Nils Truyts op LinkedIn", exact=True)).to_have_attribute(
            "href", "https://www.linkedin.com/in/nils-truyts-8981b2252/"
        )
        for link in links.all():
            expect(link).to_be_visible()
            expect(link).to_have_attribute("target", "_blank")
            expect(link.locator("svg")).to_be_visible()
    expect(page.locator("#studio, [data-studio], .lens, #aperture, [data-aperture], .grade, [data-grade]")).to_have_count(0)
    if javascript:
        menu = page.locator(".menu-button")
        menu.press("Enter")
        expect(page.locator("#navigation")).to_be_visible()
        page.keyboard.press("Escape")
        expect(menu).to_be_focused()
        menu.press("Enter")

    page.get_by_role("link", name="Portfolio", exact=True).press("Enter")
    page.get_by_role("link", name="Fotografie", exact=True).press("Enter")
    expect(page.locator("[data-results]")).to_contain_text("nog geen projecten")
    page.get_by_role("link", name="Camerawerk", exact=True).press("Enter")
    expect(page.locator(".work")).to_have_count(1)
    expect(page.locator(".work h3")).to_have_text("Rode Kruis Ninove")
    expect(page.locator('meta[name="robots"]')).to_have_attribute("content", "noindex,follow")
    expect(page.locator('script[type="application/ld+json"]')).to_have_count(0)
    if javascript:
        page.get_by_role("link", name="Alles", exact=True).press("Enter")
        expect(page.locator('script[type="application/ld+json"]')).to_have_count(1)
        expect(page.locator('meta[name="robots"]')).to_have_attribute("content", "index,follow,max-image-preview:large")
        expect(page).to_have_title("Nils Truyts Foto/Videografie")
        page.get_by_role("link", name="Camerawerk", exact=True).press("Enter")
        expect(page.locator(".work")).to_have_count(1)
        page.locator('[data-mode="list"]').press("Enter")
        expect(page.locator("[data-results].is-list")).to_be_visible()
        page.locator('[data-mode="grid"]').press("Enter")
        expect(page.locator("[data-results].is-list")).to_have_count(0)
    page.locator(".work").press("Enter")
    page.wait_for_url("**/projecten/rode-kruis-ninove")
    expect(page.locator("h1 .period")).to_have_css("color", "rgb(86, 181, 255)")
    expect(page.locator("h2 .period")).to_have_css("color", "rgb(86, 181, 255)")
    if javascript:
        enlarge = page.locator("[data-enlarge]")
        enlarge.press("Enter")
        expect(page.locator("#still img")).to_be_visible()
        page.keyboard.press("Escape")
        expect(enlarge).to_be_focused()
    page.locator(".next-work").click()
    page.wait_for_url("**/projecten/filmopleiding")
    page.locator(".back").click()
    page.locator("#diensten summary").nth(1).press("Enter")
    expect(page.locator("#diensten details").nth(1).locator("p")).to_be_visible()
    page.locator(".contact-link").click()
    page.wait_for_url("**/#contact")
    expect(page.locator("#message")).to_be_visible()

    service = page.locator("#service_id")
    date = page.locator("#preferred_date")
    if javascript:
        page.locator("#message").fill("Camera")
        expect(page.locator("#message-count [data-count]")).to_have_text("6 / 5000")
        picker = page.locator("#service-trigger")
        options = page.locator("#service-options")
        for width, action, index in [(390, "tap", 2), (1366, "click", 1), (1366, "click", 0)]:
            page.set_viewport_size({"width": width, "height": 768})
            option = service.locator("option").nth(index)
            expected = option.get_attribute("value")
            item = options.get_by_role("option").nth(index)
            if action == "tap":
                picker.tap()
                item.tap()
            else:
                picker.click()
                item.click()
            expect(options).to_be_hidden()
            expect(picker).to_be_focused()
            expect(picker).to_have_text(option.text_content())
            expect(service).to_have_value(expected)
            assert service.evaluate("el => new FormData(el.form).get('service_id')") == expected

        page.set_viewport_size({"width": 390, "height": 844})
        picker.press("Enter")
        page.keyboard.press("ArrowDown")
        page.keyboard.press("Enter")
        assert service.input_value() != ""
        picker.click()
        page.keyboard.press("Escape")
        expect(options).to_be_hidden()
        expect(picker).to_be_focused()
        expect(service).to_have_value(service.locator("option").nth(1).get_attribute("value"))
        trigger = page.locator("#date-trigger")
        trigger.press("Enter")
        expect(page.locator("#contact-calendar")).to_be_visible()
        page.keyboard.press("PageDown")
        page.keyboard.press("Enter")
        assert date.input_value() > date.get_attribute("min")
        expect(trigger).to_be_focused()
        trigger.press("Enter")
        page.locator("[data-clear-date]").press("Enter")
        expect(date).to_have_value("")
        expect(trigger).to_be_focused()
    else:
        expect(service).to_be_visible()
        expect(date).to_be_visible()
        service.select_option(index=1)
        date.fill(date.get_attribute("min"))

    for width in [320, 360, 375, 430, 640, 768, 811, 920, 1024, 1330, 1920]:
        page.set_viewport_size({"width": width, "height": 820})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
    if javascript:
        chapters = page.locator(".chapters a")
        chapters.first.press("ArrowDown")
        expect(chapters.nth(1)).to_be_focused()
        page.keyboard.press("End")
        expect(chapters.last).to_be_focused()
    page.set_viewport_size({"width": 360, "height": 780})
    page.locator("footer").get_by_role("link", name="Privacy", exact=True).click()
    page.wait_for_url("**/privacy")
    expect(page.locator("h1 .period")).to_have_css("color", "rgb(86, 181, 255)")
    expect(page.locator("main")).to_contain_text("Cookies")
    expect(page.locator("main")).not_to_contain_text("fotostudio", ignore_case=True)
    page.goto("http://127.0.0.1:8080/beheer/inloggen")
    password = page.locator('input[name="password"]')
    expect(password).to_have_attribute("type", "password")
    if javascript:
        toggle = page.locator("[data-password-toggle]")
        toggle.press("Enter")
        expect(password).to_have_attribute("type", "text")
        toggle.press("Enter")
        expect(password).to_have_attribute("type", "password")
    assert not errors, errors
    page.close()


if __name__ == "__main__":
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        check_analytics(browser)
        for enabled in (True, False):
            check_portfolio(browser, enabled)
        browser.close()
        print("OK: cookiekeuze, blauwe punten, portfolio, filters, toetsenbord en schermbreedtes met en zonder JavaScript.")
