@extends('layouts.app')

@section('title', 'Edit Daftar Penyaluran Kolektif — '.$daftar->kode_daftar)
@section('header', 'Kelola Daftar Penyaluran Kolektif: '.$daftar->kode_daftar)

@section('content')
    @include('penyaluran-kolektif._form')
@endsection
