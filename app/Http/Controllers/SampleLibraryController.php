<?php

namespace App\Http\Controllers;

use App\Exceptions\LibraryNotEmpty;
use App\Services\SampleLibrary;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;

class SampleLibraryController extends Controller
{
    public function store(SampleLibrary $sample): RedirectResponse
    {
        try {
            $sample->load();
        } catch (LibraryNotEmpty) {
            Toast::error(__('A biblioteca de exemplo só pode ser carregada em uma biblioteca vazia'));

            return to_route('home');
        }

        Toast::success(__('Biblioteca de exemplo carregada'), __('Remova os livros de exemplo quando quiser começar a sua.'));

        return to_route('home');
    }
}
