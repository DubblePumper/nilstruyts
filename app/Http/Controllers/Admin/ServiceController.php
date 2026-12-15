<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::query()->orderBy('id')->paginate(12),
        ]);
    }

    public function create(): View
    {
        return $this->edit(new Service);
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', compact('service'));
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        return $this->update($request, new Service);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->fill($request->validated())->saveOrFail();

        return to_route('admin.services.index')->with('status', 'Dienst opgeslagen.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return to_route('admin.services.index')->with('status', 'Dienst verwijderd.');
    }
}
