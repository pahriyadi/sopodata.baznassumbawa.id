@extends('layouts.app')

@section('title', 'Edit SPPD — '.$sppd->nomor_sppd)
@section('header', 'Edit Surat Tugas & SPPD: '.$sppd->nomor_sppd)

@section('content')
    @include('sppd._form')
@endsection
