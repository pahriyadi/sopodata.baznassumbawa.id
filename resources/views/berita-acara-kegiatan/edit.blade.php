@extends('layouts.app')

@section('title', 'Edit Berita Acara — '.$ba->nomor_berita_acara)
@section('header', 'Edit Berita Acara: '.$ba->nomor_berita_acara)

@section('content')
    @include('berita-acara-kegiatan._form')
@endsection
