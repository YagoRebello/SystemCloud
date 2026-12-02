@extends('layouts.app')
@section('title', 'Importar KML')
@section('subtitle', 'Pontos do Google Maps — suporte a KMZ será adicionado depois')

@section('content')
    <form method="POST" action="{{ route('imports.kml.store') }}" enctype="multipart/form-data" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        <p class="text-sm text-slate-600">Envie o arquivo .kml do Google My Maps. Pontos com coordenadas ou apenas endereço são aceitos. Vínculo automático usa o código do ponto (ex.: 000780) comparado ao cadastro (780).</p>
        <input type="file" name="file" accept=".kml,.xml" required class="block w-full text-sm">
        @error('file') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Ler pontos</button>
    </form>
@endsection
