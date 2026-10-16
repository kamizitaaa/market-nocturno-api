<?php

namespace App\Http\Controllers;

use App\Models\HomeSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    // Público: solo los slides activos, ordenados
    public function index()
    {
        $slides = HomeSlide::where('activo', true)
            ->orderBy('orden')
            ->get();

        return response()->json($slides);
    }

    // Admin: todos los slides (activos e inactivos)
    public function adminIndex()
    {
        $slides = HomeSlide::orderBy('orden')->get();

        return response()->json($slides);
    }

    // Admin: agregar un slide nuevo (con imagen)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'titulo' => 'nullable|string|max:255',
            'orden' => 'nullable|integer',
            'imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ruta = $request->file('imagen')->store('home', 'public');

        $slide = HomeSlide::create([
            'imagen' => asset('storage/' . $ruta),
            'titulo' => $request->titulo,
            'orden' => $request->orden ?? 0,
            'activo' => true,
        ]);

        return response()->json([
            'message' => 'Imagen agregada correctamente',
            'slide' => $slide
        ], 201);
    }

    // Admin: activar/desactivar rápido
    public function toggleActivo($id)
    {
        $slide = HomeSlide::find($id);

        if (!$slide) {
            return response()->json(['message' => 'Imagen no encontrada'], 404);
        }

        $slide->activo = !$slide->activo;
        $slide->save();

        return response()->json([
            'message' => 'Estado actualizado correctamente',
            'slide' => $slide
        ]);
    }

    // Admin: eliminar
    public function destroy($id)
    {
        $slide = HomeSlide::find($id);

        if (!$slide) {
            return response()->json(['message' => 'Imagen no encontrada'], 404);
        }

        if ($slide->imagen) {
            $ruta = str_replace('/storage/', '', parse_url($slide->imagen, PHP_URL_PATH));
            Storage::disk('public')->delete($ruta);
        }

        $slide->delete();

        return response()->json(['message' => 'Imagen eliminada correctamente']);
    }
}