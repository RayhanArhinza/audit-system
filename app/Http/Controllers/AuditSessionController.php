<?php

namespace App\Http\Controllers;

use App\Models\AuditSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditSessionController extends Controller
{
    public function index()
    {
        $sessions = AuditSession::where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('audit.sessions.index', compact('sessions'));
    }

    public function create()
    {
        return view('audit.sessions.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_audit' => 'required|string|max:255',
        ]);

        $session = AuditSession::create([
            'user_id' => Auth::id(),
            'nama_audit' => $validated['nama_audit'],
            'status' => 'draft',
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Session audit berhasil dibuat');
    }

    public function show(AuditSession $session)
    {
        if ($session->user_id !== Auth::id()) {
            abort(403);
        }

        return view('audit.sessions.show', compact('session'));
    }

    public function destroy(AuditSession $session)
    {
        if ($session->user_id !== Auth::id()) {
            abort(403);
        }

        $session->delete();

        return redirect()->route('sessions.index')
            ->with('success', 'Session audit berhasil dihapus');
    }
}