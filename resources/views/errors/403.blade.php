@extends('errors.layout')

@section('code', '403')
@section('title', 'You can’t open this page')
@section('message', $exception->getMessage() ?: 'Your account does not have access to this area.')
