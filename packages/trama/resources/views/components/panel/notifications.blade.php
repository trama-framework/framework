{{--
    The notifications of a panel, over the page, at its top end corner: what a step said with notify(), and what went
    wrong in a submit. Each is a short text, with an icon of its kind and a button that dismisses it.

    A screen reader hears them: the two lists are live regions that exist before any notification does, one polite,
    for what went well, and one assertive, for what went wrong. What went well leaves by itself after a while, unless
    the pointer or the focus is on it; what went wrong stays until it is dismissed. A step that leaves the page hands
    its notification to the next page, which shows it when it opens (resources/js/index.js).

    It is written in every page of a panel, so it is kept short, and in few lines: the two lists are drawn from one
    template when the page starts, its icons are drawn by the stylesheet, which the browser keeps, and what a
    notification reacts to is bound by the script.
--}}
@php $dismiss = __('trama::layout.notifications.dismiss'); @endphp

<div x-data="tramaNotifications" x-on:trama-notify.window="show($event.detail)" class="trama-notifications" role="region" aria-label="{{ __('trama::layout.notifications.label') }}">
<template x-for="kind in ['error', 'success']"><div class="trama-notifications-list" x-bind:aria-live="kind === 'error' ? 'assertive' : 'polite'">
<template x-for="item in of(kind)" x-bind:key="item.id"><div class="trama-notification" x-bind:class="'trama-notification-' + kind" x-bind="held(item)">
<span class="trama-notification-icon" aria-hidden="true"></span>
<div class="trama-notification-body"><p class="trama-notification-text" x-text="item.text"></p><template x-for="detail in item.details"><p class="trama-notification-detail" x-text="detail"></p></template><template x-if="item.code"><p class="trama-notification-help"><span x-text="item.help"></span> <code x-text="item.code"></code></p></template></div>
<button type="button" class="trama-notification-dismiss" aria-label="{{ $dismiss }}" title="{{ $dismiss }}" x-on:click="dismiss(item)"></button>
</div></template>
</div></template>
</div>
