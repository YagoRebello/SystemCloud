@extends('layouts.app')
@section('title', 'Novo relatório de despesas')
@section('subtitle', 'Preencha a planilha semanal')

@section('content')
    @include('expenses._form', [
        'action' => route('expenses.store'),
        'method' => 'POST',
    ])
@endsection