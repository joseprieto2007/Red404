@extends('errors::minimal')
@section('title', 'Acceso denegado')
@section('code', '403')
@section('message', match($exception->getMessage()) {
    '', 'This action is unauthorized.', 'Invalid signature.' => 'No tienes permiso para acceder a esta página.',
    default => $exception->getMessage(),
})
