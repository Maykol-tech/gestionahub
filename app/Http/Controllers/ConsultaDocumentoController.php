<?php

namespace App\Http\Controllers;

use App\Rules\DocumentoValido;
use App\Support\ConsultaDocumento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Botón "Buscar" de RUC/DNI en los formularios del panel (clientes, comprobantes, Configuración > Negocio).
 * Lo usan los usuarios del negocio y el superadmin. No lee datos de ningún negocio: solo llama al proveedor externo.
 *
 * Respuestas (siempre JSON):
 *   200 {ok:true, data:{...}}   encontrado
 *   404 {ok:false, message}     no encontrado o el proveedor no respondió
 *   403 {ok:false, message}     la consulta está apagada o sin token, o el negocio no está activo
 *   422 {ok:false, message, errors}  formato inválido
 */
class ConsultaDocumentoController extends Controller
{
    public function consultar(Request $request): JsonResponse
    {
        // Igual que EnsureTenantActive: un negocio suspendido, cancelado o inexistente no consulta (la consulta tiene costo).
        // El superadmin pasa siempre, tenga o no negocio.
        $usuario = $request->user();
        if (! $usuario->hasRole('superadmin')) {
            $tenant = $usuario->tenant;
            if (! $tenant || in_array($tenant->estado, ['suspendido', 'cancelado'], true)) {
                return response()->json(['ok' => false, 'message' => 'El negocio no está activo.'], 403);
            }
        }

        $v = Validator::make($request->all(), [
            'tipo' => ['required', 'in:ruc,dni'],
            'numero' => ['required', 'string', new DocumentoValido(in_array($request->input('tipo'), ['ruc', 'dni'], true) ? $request->input('tipo') : null)],
        ], [
            'tipo.required' => 'Indica si es RUC o DNI.',
            'tipo.in' => 'Indica si es RUC o DNI.',
            'numero.required' => 'Escribe el número del documento.',
            'numero.string' => 'Escribe el número del documento.',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first(), 'errors' => $v->errors()], 422);
        }

        if (! ConsultaDocumento::disponible()) {
            return response()->json(['ok' => false, 'message' => 'La consulta de documentos no está activada.'], 403);
        }

        $numero = (string) $request->input('numero');
        $datos = $request->input('tipo') === 'ruc' ? ConsultaDocumento::consultarRuc($numero) : ConsultaDocumento::consultarDni($numero);

        if ($datos === null) {
            return response()->json(['ok' => false, 'message' => 'No se encontró el documento o el servicio no respondió.'], 404);
        }

        return response()->json(['ok' => true, 'data' => $datos]);
    }
}
