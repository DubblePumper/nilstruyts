<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SavePortfolioImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['settings' => Setting::current()]);
    }

    public function update(SettingRequest $request, SavePortfolioImages $images): RedirectResponse
    {
        $images->handle(Setting::current(), $request->validated());

        return to_route('admin.settings.edit')->with('status', 'Website bijgewerkt.');
    }
}
