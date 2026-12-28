@extends('errors::minimal')

@section('title', 'Sesi Tidak Diperbolehkan')
@section('code', '401')
@section('message', 'Autentikasi Diperlukan')
@section('description', 'Sesi Anda belum terautentikasi atau akses memerlukan login. Silakan masuk menggunakan akun yang berwenang.')
