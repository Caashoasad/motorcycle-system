@extends('errors.layout')

@section('code', '429')
@section('icon', 'bi-hourglass-split')
@section('title', __('Too many attempts'))
@section('message', __('Please wait a minute, then try again.'))
