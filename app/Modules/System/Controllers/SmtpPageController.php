<?php

namespace App\Modules\System\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\System\Services\SmtpSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmtpPageController extends Controller
{
    public function edit(SmtpSettings $settings): View
    {
        return view('system.smtp', ['smtp' => $settings->status()]);
    }

    public function update(Request $request, SmtpSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:253', 'regex:/^[a-z0-9.-]+$/iD'],
            'port' => ['required', 'integer', 'in:25,465,587,2525'],
            'scheme' => ['required', 'in:smtp,smtps'],
            'username' => ['nullable', 'string', 'max:191'], 'password' => ['nullable', 'string', 'max:512'],
            'from_address' => ['required', 'email', 'max:191'], 'from_name' => ['required', 'string', 'max:100'],
        ]);
        $settings->save($request->user()->id, $data);

        return redirect()->route('smtp.edit')->with('success', 'Borrador SMTP guardado. Prueba el envío para activarlo.');
    }

    public function test(Request $request, SmtpSettings $settings): RedirectResponse
    {
        $settings->testAndActivate($request->user()->id);

        return redirect()->route('smtp.edit')->with('success', 'Correo de prueba enviado. Configuración SMTP activada.');
    }
}
