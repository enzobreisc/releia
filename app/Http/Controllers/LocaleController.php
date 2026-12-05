<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Requests\UpdateLocaleRequest;
use App\Services\LocaleService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function update(UpdateLocaleRequest $request, LocaleService $locales): RedirectResponse
    {
        $locale = Locale::from($request->string('locale')->toString());

        $locales->change($locale);

        Toast::success(__('Idioma alterado'), $locale->nativeName());

        return back();
    }
}
