"""Check project ordering with built assets, a loopback PHP server and disposable SQLite."""

import os
import secrets
import socket
import subprocess
import time
from contextlib import contextmanager
from pathlib import Path
from tempfile import TemporaryDirectory

from playwright.sync_api import Browser, Locator, Page, expect, sync_playwright


ROOT = Path(__file__).resolve().parents[2]
SEED = r"""
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('testing') || DB::connection()->getDriverName() !== 'sqlite'
    || DB::connection()->getDatabaseName() !== getenv('DB_DATABASE')) {
    throw new RuntimeException('Expected an isolated SQLite database.');
}
if (Artisan::call('migrate', ['--no-interaction' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
App\Models\User::factory()->create([
    'email' => 'order@example.test', 'is_admin' => true, 'password' => stream_get_contents(STDIN),
]);
foreach (['Portret', 'Concert', 'Reportage'] as $title) {
    App\Models\Project::factory()->create(['title' => $title, 'category' => 'Fotografie']);
}
"""


@contextmanager
def local_portfolio():
    if (ROOT / "public/hot").exists() or not (ROOT / "public/build/manifest.json").exists():
        raise RuntimeError("Stop the Vite dev server and run npm run build first.")
    with TemporaryDirectory() as temp:
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            host, port = sock.getsockname()
        address = f"{host}:{port}"
        database = Path(temp) / "projects.sqlite"
        database.touch()
        env = dict(
            os.environ, APP_ENV="testing", APP_DEBUG="false", APP_URL=f"http://{address}",
            APP_KEY=secrets.token_hex(16), APP_CONFIG_CACHE=str(Path(temp) / "config.php"),
            APP_ROUTES_CACHE=str(Path(temp) / "routes.php"), VIEW_COMPILED_PATH=temp,
            DB_CONNECTION="sqlite", DB_DATABASE=str(database), DB_URL="null",
            CACHE_STORE="array", SESSION_DRIVER="database", SESSION_CONNECTION="sqlite",
            SESSION_SECURE_COOKIE="false", SESSION_DOMAIN="null", LOG_CHANNEL="stderr",
        )
        password = secrets.token_urlsafe(24)
        subprocess.run(["php", "-r", SEED], input=password, text=True, env=env, cwd=ROOT, check=True)
        router = ROOT / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
        server = subprocess.Popen(
            ["php", "-S", address, str(router)], cwd=ROOT / "public", env=env,
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        try:
            for _ in range(100):
                if server.poll() is not None:
                    raise RuntimeError("Local PHP server exited.")
                with socket.socket() as sock:
                    if sock.connect_ex((host, port)) == 0:
                        break
                time.sleep(0.05)
            else:
                raise TimeoutError("Local PHP server did not start.")
            yield env["APP_URL"], password
        finally:
            server.terminate()
            server.wait(timeout=10)


def center(handle: Locator) -> dict[str, float]:
    box = handle.bounding_box()
    assert box is not None, "Drag handle should be visible."
    return {"x": box["x"] + box["width"] / 2, "y": box["y"] + box["height"] / 2}


def check_drag(page: Page) -> None:
    handles = page.locator("[data-drag-handle]")
    expect(handles.first).to_be_visible()
    handles.last.hover()
    page.mouse.down()
    page.mouse.move(**center(handles.first), steps=8)
    expect(page.locator("article.dragging")).to_be_visible()
    page.keyboard.press("Escape")
    page.mouse.up()
    expect(page.locator("article.dragging, [role=status]")).to_have_count(0)
    expect(page.locator("article h2")).to_have_text(["Portret", "Concert", "Reportage"])

    handles.last.drag_to(handles.first)
    expect(page.get_by_role("status")).to_have_text("Reportage staat op plaats 1.")
    page.reload()
    expect(page.locator("article h2")).to_have_text(["Reportage", "Portret", "Concert"])

    page.set_viewport_size({"width": 390, "height": 844})
    handles.nth(1).evaluate("el => el.scrollIntoView({block: 'center', behavior: 'instant'})")
    client = page.context.new_cdp_session(page)
    for event, handle in [("touchStart", handles.first), ("touchMove", handles.last), ("touchEnd", None)]:
        points = [center(handle)] if handle is not None else []
        client.send("Input.dispatchTouchEvent", {"type": event, "touchPoints": points})
    client.detach()
    expect(page.get_by_role("status")).to_have_text("Reportage staat op plaats 3.")


def check_order(browser: Browser, url: str, password: str, javascript: bool) -> None:
    page = browser.new_page(base_url=url, java_script_enabled=javascript, reduced_motion="reduce",
                            has_touch=True, viewport={"width": 1366, "height": 900})
    errors = []
    page.on("pageerror", lambda exc: errors.append(str(exc)))
    page.goto("/beheer/inloggen")
    page.locator('[name="email"]').fill("order@example.test")
    page.locator('[name="password"]').fill(password)
    page.get_by_role("button", name="Inloggen").press("Enter")
    titles = page.locator("article h2")
    expect(titles).to_have_text(["Portret", "Concert", "Reportage"])
    expect(page.get_by_role("button", name="Portret omhoog")).to_be_disabled()
    expect(page.get_by_role("button", name="Reportage omlaag")).to_be_disabled()
    if javascript:
        check_drag(page)
    else:
        expect(page.locator("[data-drag-handle]").first).to_be_hidden()
        expect(page.locator("[data-button-hint]")).to_be_visible()

    for width in [320, 390, 768, 1024, 1366]:
        page.set_viewport_size({"width": width, "height": 844})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
    page.get_by_role("button", name="Portret omlaag").press("Enter")
    expect(titles).to_have_text(["Concert", "Portret", "Reportage"])
    page.get_by_role("button", name="Portret omhoog").press("Space")
    expect(titles).to_have_text(["Portret", "Concert", "Reportage"])
    page.get_by_role("button", name="Reportage bovenaan zetten").press("Enter")
    expect(titles).to_have_text(["Reportage", "Portret", "Concert"])
    page.goto("/")
    expect(page.locator(".work h3")).to_have_text(["Reportage", "Portret", "Concert"])
    assert not errors, errors
    page.close()


if __name__ == "__main__":
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        for enabled in (True, False):
            with local_portfolio() as (url, password):
                check_order(browser, url, password, enabled)
        browser.close()
        print("OK: slepen met muis en aanraakscherm, toetsenbord met en zonder JavaScript.")
