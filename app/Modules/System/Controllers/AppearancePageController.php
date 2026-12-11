<?php

namespace App\Modules\System\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\System\Services\CompanyAppearance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppearancePageController extends Controller
{
    public function edit(CompanyAppearance $appearance): View
    {
        return view('system.appearance', ['appearance' => $appearance->current()]);
    }

    public function update(Request $request, CompanyAppearance $appearance): RedirectResponse
    {
        $hex = 'regex:/^#[0-9a-f]{6}$/iD';
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:80'], 'subtitulo' => ['required', 'string', 'max:100'],
            'acento_claro' => ['required', $hex], 'acento_oscuro' => ['required', $hex], 'barra' => ['required', $hex],
            'logo' => ['nullable', 'image', 'mimes:png,jpeg,jpg', 'max:300', 'dimensions:max_width=1200,max_height=1200'],
            'quitar_logo' => ['nullable', 'boolean'],
        ]);
        $appearance->update($request->user()->id, $data, $request->file('logo'), $request->boolean('quitar_logo'));

        return redirect()->route('appearance.edit')->with('success', 'Apariencia actualizada.');
    }

    public function logo(string $version, CompanyAppearance $appearance): Response
    {
        abort_unless($appearance->current()['logo_hash'] === $version, 404);
        $logo = DB::table('company_appearance')->where('id', 1)->where('logo_hash', $version)->first(['logo_mime', 'logo_data']);
        abort_unless($logo && in_array($logo->logo_mime, ['image/png', 'image/jpeg'], true), 404);

        return response(base64_decode($logo->logo_data, true), 200, [
            'Content-Type' => $logo->logo_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400, immutable',
        ]);
    }
}
