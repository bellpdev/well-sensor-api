<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Company::withCount('wells')->orderBy('id');
        if (! empty($filters['search'])) {
            $search = addcslashes($filters['search'], '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Tanpa per_page: pertahankan response lama berupa array.
        $companies = isset($filters['per_page'])
            ? $query->paginate($filters['per_page'])
            : $query->get();

        return response()->json(['status' => 'success', 'data' => $companies]);
    }

    public function store(StoreCompanyRequest $request)
    {
        $company = Company::create($request->validated());

        return response()->json([
            'status' => 'success', 'message' => 'Company berhasil ditambahkan', 'data' => $company,
        ], 201);
    }

    public function show(Company $company)
    {
        return response()->json([
            'status' => 'success', 'data' => $company->load('wells'),
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $company->update($request->validated());

        return response()->json([
            'status' => 'success', 'message' => 'Company berhasil diperbarui', 'data' => $company->refresh(),
        ]);
    }

    public function destroy(Company $company)
    {
        // Hindari penghapusan berantai sensor/dataset secara tidak sengaja.
        if ($company->wells()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Company masih memiliki well. Hapus atau pindahkan well terlebih dahulu.',
            ], 409);
        }

        $company->delete();
        return response()->json(['status' => 'success', 'message' => 'Company berhasil dihapus']);
    }
}
