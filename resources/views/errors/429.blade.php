@extends('errors::minimal')

@section('title', 'Terlalu Banyak Permintaan')
@section('code', '429')
@section('message', 'Permintaan Terlalu Sering')
@section('description', 'Anda telah melakukan terlalu banyak percobaan dalam waktu singkat. Tunggu beberapa saat sebelum mencoba kembali.')
