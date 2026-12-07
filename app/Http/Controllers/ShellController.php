<?php

namespace App\Http\Controllers;

use App\Services\ShellService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShellController extends Controller
{
    public function index(Request $request): View
    {
        return view('shell.index', []);
    }

    public function store(Request $request, ShellService $shellService): JsonResponse
    {
        $request->validate([
            'secret' => ['required', 'string'],
            'command' => ['required', 'string', 'max:2000'],
        ]);

        $secret = (string) $request->input('secret');
        $command = (string) $request->input('command');

        $result = $shellService->execute($secret, $command);

        return response()->json($result['body'], $result['status']);
    }
}
