<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Master kendaraan fasilitas kantor (plat, jenis BBM, km/liter, pemakai). */
class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::with('user')->withCount('claims')->orderBy('plate')->get();
        $users = $this->drivers();

        return view('admin.bbm.vehicles', compact('vehicles', 'users'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $vehicle = Vehicle::create($data);
        AuditLog::log('vehicle_create', 'Vehicle', $vehicle->id, null, $vehicle->toArray());

        return redirect()->route('admin.vehicles.index')->with('success', 'Kendaraan ditambahkan.');
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $data = $this->validated($request, $vehicle);
        $old = $vehicle->toArray();
        $vehicle->update($data);
        AuditLog::log('vehicle_update', 'Vehicle', $vehicle->id, $old, $vehicle->fresh()->toArray());

        return redirect()->route('admin.vehicles.index')->with('success', 'Kendaraan diperbarui.');
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->claims()->exists()) {
            return back()->with('error', 'Kendaraan sudah punya klaim BBM, tidak bisa dihapus. Nonaktifkan saja.');
        }

        $old = $vehicle->toArray();
        $vehicle->delete();
        AuditLog::log('vehicle_delete', 'Vehicle', $old['id'], $old, null);

        return redirect()->route('admin.vehicles.index')->with('success', 'Kendaraan dihapus.');
    }

    protected function validated(Request $request, ?Vehicle $vehicle = null): array
    {
        $data = $request->validate([
            'plate' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate')->ignore($vehicle?->id)],
            'name' => 'required|string|max:100',
            'fuel_type' => 'required|in:' . implode(',', array_keys(Vehicle::FUEL_TYPES)),
            'km_per_liter' => 'required|numeric|min:1|max:99',
            'user_id' => ['nullable', 'integer', Rule::in($this->drivers()->pluck('id')->all())],
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
        ], [
            'plate.unique' => 'Plat nomor sudah terdaftar.',
            'km_per_liter.min' => 'Konsumsi minimal 1 km per liter.',
        ]);

        $data['plate'] = strtoupper(trim($data['plate']));
        $data['user_id'] = $data['user_id'] ?? null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /** Pemakai kendaraan: atasan saja (sales tidak klaim BBM). */
    protected function drivers()
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'atasan'))
            ->orderBy('name')->get(['id', 'name', 'employee_id']);
    }
}
