<?php
$adminIcons = [
    'box'=>'M12 3l9 5v8l-9 5-9-5V8l9-5zm0 10l9-5m-9 5L3 8m9 5v8M7.5 5.5l9 5',
    'clipboard'=>'M9 4H5v17h14V4h-4M9 3h6v4H9zm-1 9h8m-8 4h8',
    'users'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-4m-6-7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm3-4a4 4 0 0 1 0 8',
    'chart'=>'M4 20h16M6 16v-5m6 5V7m6 9V3',
    'tag'=>'M3 4h9l9 9-9 9-9-9V4zm5 5h.01',
    'truck'=>'M3 6h12v12H3zm12 5h4l3 4v3h-7M8 19a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm12 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0z',
    'settings'=>'M4 7h16M4 12h16M4 17h16M8 5v4m8 1v4m-6 1v4',
    'store'=>'M4 9l2-5h12l2 5v11H4zm0 0h16m-10 11v-6h4v6',
    'pin'=>'M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 1 1 16 0zm-5 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
    'history'=>'M3 12a9 9 0 1 1 3 6.7M3 5v7h7m2-5v5l4 2',
    'cancel'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0zm-6-3l-6 6m0-6l6 6',
    'search'=>'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0zm-1.5 4.5L21 21',
    'basket'=>'M3 10h18l-2 11H5L3 10zm4 0l4-7m6 7l-4-7m-4 11v3m6-3v3',
];
$adminIcon = static function (string $icon) use ($adminIcons): string {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$adminIcons[$icon].'"/></svg>';
};
