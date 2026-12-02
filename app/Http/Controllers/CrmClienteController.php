<?php

namespace App\Http\Controllers;

use App\Models\CrmCliente;
use Illuminate\Http\Request;

class CrmClienteController extends Controller
{
    public function index()
    {
        return response()->json(CrmCliente::all(), 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:120',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:120',
            'fuente' => 'nullable|string',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        // Un celular = un cliente: si ya existe, se devuelve el mismo
        $cliente = ! empty($validated['telefono'])
            ? CrmCliente::where('tenant_id', $validated['tenant_id'])->where('telefono', $validated['telefono'])->first()
            : null;
        if ($cliente) {
            return response()->json(['success' => true, 'data' => $cliente, 'message' => 'El cliente ya existía'], 200);
        }
        $cliente = CrmCliente::create($validated);

        return response()->json(['success' => true, 'data' => $cliente, 'message' => 'Cliente creado'], 201);
    }

    public function importar(Request $request)
    {
        $path = storage_path('app/clientes.csv');
        
        if (!file_exists($path)) {
            return response()->json(['success' => false, 'message' => 'Archivo CSV no encontrado'], 404);
        }

        $file = fopen($path, 'r');
        fgetcsv($file); // Saltar cabeceras
        $count = 0;

        while ($row = fgetcsv($file)) {
            $tenantId = $request->user()->tenant_id;
            $telefono = trim((string) ($row[1] ?? ''));
            // No repite clientes: si el celular ya existe, se salta la fila
            if ($telefono !== '' && CrmCliente::where('tenant_id', $tenantId)->where('telefono', $telefono)->exists()) {
                continue;
            }
            CrmCliente::create([
                'tenant_id' => $tenantId,
                'nombre' => $row[0],
                'telefono' => $telefono ?: null,
                'email' => $row[2] ?? null,
                'fuente' => $row[3] ?? 'importacion',
            ]);
            $count++;
        }
        fclose($file);

        return response()->json(['success' => true, 'message' => "Se importaron $count clientes correctamente"], 200);
    }

    public function show($id)
    {
        return response()->json(CrmCliente::findOrFail($id), 200);
    }

    public function update(Request $request, $id)
    {
        $cliente = CrmCliente::query()->where('tenant_id', $request->user()->tenant_id)->findOrFail($id);

        // Solo los datos de contacto: tenant_id, tarjeta_token, puntos o score nunca se toman del request
        $validated = $request->validate([
            'nombre' => 'sometimes|required|string|max:120',
            'telefono' => 'sometimes|nullable|string|max:20',
            'email' => 'sometimes|nullable|email|max:120',
            'dni' => 'sometimes|nullable|string|max:15',
            'direccion' => 'sometimes|nullable|string|max:255',
            'distrito' => 'sometimes|nullable|string|max:100',
            'fuente' => 'sometimes|nullable|string|max:50',
            'notas' => 'sometimes|nullable|string|max:1000',
        ]);

        $cliente->update($validated);

        return response()->json(['success' => true, 'data' => $cliente], 200);
    }

    public function destroy($id)
    {
        CrmCliente::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Cliente eliminado'], 200);
    }
}