<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::latest()->orderByDesc('id')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request) + ['created_by' => auth()->id()];
        $announcement = Announcement::create($data);
        AuditLog::log('announcement_created', 'Announcement', $announcement->id);

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman ditambah');
    }

    public function update(Request $request, Announcement $announcement)
    {
        $old = $announcement->file_path;
        $announcement->update($this->data($request));
        if ($old && $old !== $announcement->file_path) {
            Storage::disk('supabase')->delete($old);
        }
        AuditLog::log('announcement_updated', 'Announcement', $announcement->id);

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman disimpan');
    }

    public function destroy(Announcement $announcement)
    {
        if ($announcement->file_path) {
            Storage::disk('supabase')->delete($announcement->file_path);
        }
        $announcement->delete();
        AuditLog::log('announcement_deleted', 'Announcement', $announcement->id);

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman dihapus');
    }

    /** Validasi + upload PDF. Batas 4 MB: request Vercel maksimal 4,5 MB. */
    private function data(Request $request): array
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:5000',
            'file' => 'nullable|file|mimes:pdf|max:4096',
        ], [
            'file.mimes' => 'Dokumen harus PDF.',
            'file.max' => 'Dokumen maksimal 4 MB.',
            'file.uploaded' => 'Dokumen gagal diupload (maksimal 4 MB).',
        ]);

        $data = [
            'title' => $request->title,
            'body' => $request->body,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($file = $request->file('file')) {
            $data['file_path'] = $file->store('announcements', 'supabase');
            $data['file_name'] = mb_substr($file->getClientOriginalName(), -200);
        } elseif ($request->boolean('remove_file')) {
            $data['file_path'] = $data['file_name'] = null;
        }

        return $data;
    }
}
