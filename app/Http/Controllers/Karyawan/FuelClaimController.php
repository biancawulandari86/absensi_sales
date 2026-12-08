<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FuelClaim;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Klaim BBM milik sendiri. Dipakai sales (karyawan.bbm.*) dan atasan (atasan.saya.bbm.*) lewat helper my_route_name().
 * Hanya audit/monitoring: tidak masuk payroll. Admin yang ACC.
 */
class FuelClaimController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $request->validate(['status' => 'nullable|in:' . implode(',', array_keys(FuelClaim::STATUSES))]);

        $claims = FuelClaim::with('vehicle')
            ->where('user_id', $user->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('claim_date')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        $hasVehicle = Vehicle::where('user_id', $user->id)->where('is_active', true)->exists();

        return view('karyawan.bbm.index', compact('claims', 'hasVehicle'));
    }

    public function create()
    {
        $vehicles = $this->myVehicles();

        if ($vehicles->isEmpty()) {
            return redirect()->route(my_route_name('bbm.index'))
                ->with('error', 'Belum ada kendaraan yang dipasang ke akun Anda. Hubungi admin.');
        }

        $lastOdo = FuelClaim::whereIn('vehicle_id', $vehicles->pluck('id'))
            ->where('status', '!=', 'rejected')
            ->selectRaw('vehicle_id, max(odometer_km) as odo')
            ->groupBy('vehicle_id')
            ->pluck('odo', 'vehicle_id');

        return view('karyawan.bbm.create', compact('vehicles', 'lastOdo'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => 'required|integer',
            'claim_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'fuel_type' => 'required|in:' . implode(',', array_keys(Vehicle::FUEL_TYPES)),
            'liters' => 'required|numeric|min:0.5|max:500',
            'total_amount' => 'required|numeric|min:1000|max:100000000',
            'odometer_km' => 'required|integer|min:0|max:9999999',
            'full_tank' => 'nullable|boolean',
            'receipt' => 'required|file|mimes:jpg,jpeg,png|max:4096',
            'notes' => 'nullable|string|max:1000',
        ], [
            'receipt.required' => 'Foto nota wajib dilampirkan.',
            'receipt.mimes' => 'Foto nota harus jpg atau png.',
            'receipt.max' => 'Foto nota maksimal 4 MB.',
            'claim_date.before_or_equal' => 'Tanggal nota tidak boleh di masa depan.',
        ]);

        $vehicle = $this->myVehicles()->firstWhere('id', (int) $data['vehicle_id']);
        if (!$vehicle) {
            return back()->withInput()->with('error', 'Kendaraan tidak ditemukan atau bukan kendaraan Anda.');
        }

        $lastOdo = (int) FuelClaim::where('vehicle_id', $vehicle->id)->where('status', '!=', 'rejected')->max('odometer_km');
        if ($lastOdo > 0 && (int) $data['odometer_km'] <= $lastOdo) {
            return back()->withInput()->withErrors([
                'odometer_km' => 'Odometer harus lebih besar dari klaim sebelumnya (' . number_format($lastOdo, 0, ',', '.') . ' km).',
            ]);
        }

        $dupe = FuelClaim::where('vehicle_id', $vehicle->id)
            ->where('status', '!=', 'rejected')
            ->whereDate('claim_date', $data['claim_date'])
            ->where('liters', $data['liters'])
            ->where('total_amount', $data['total_amount'])
            ->exists();
        if ($dupe) {
            return back()->withInput()->with('error', 'Klaim dengan tanggal, liter, dan total yang sama sudah ada.');
        }

        $path = $request->file('receipt')->store('fuel-receipts', 'supabase');

        $claim = FuelClaim::create([
            'user_id' => auth()->id(),
            'vehicle_id' => $vehicle->id,
            'claim_date' => $data['claim_date'],
            'fuel_type' => $data['fuel_type'],
            'liters' => $data['liters'],
            'price_per_liter' => round($data['total_amount'] / $data['liters'], 2),
            'total_amount' => $data['total_amount'],
            'odometer_km' => $data['odometer_km'],
            'full_tank' => $request->boolean('full_tank'),
            'receipt_photo' => $path,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        AuditLog::log('fuel_claim_create', 'FuelClaim', $claim->id, null, $claim->toArray());

        return redirect()->route(my_route_name('bbm.index'))->with('success', 'Klaim BBM dikirim. Menunggu persetujuan admin.');
    }

    public function show(FuelClaim $claim)
    {
        abort_unless($claim->user_id === auth()->id(), 403);
        $claim->load(['vehicle', 'reviewer']);

        return view('karyawan.bbm.show', compact('claim'));
    }

    public function destroy(FuelClaim $claim)
    {
        abort_unless($claim->user_id === auth()->id(), 403);

        if (!$claim->isPending()) {
            return back()->with('error', 'Hanya klaim yang masih menunggu yang bisa dihapus.');
        }

        $old = $claim->toArray();
        if ($claim->receipt_photo) {
            Storage::disk('supabase')->delete($claim->receipt_photo);
        }
        $claim->delete();
        AuditLog::log('fuel_claim_delete', 'FuelClaim', $old['id'], $old, null);

        return redirect()->route(my_route_name('bbm.index'))->with('success', 'Klaim dihapus.');
    }

    /** Kendaraan aktif yang dipasang ke user. */
    protected function myVehicles()
    {
        return Vehicle::where('user_id', auth()->id())->where('is_active', true)->orderBy('plate')->get();
    }
}
