<?php
// Build with 2.8 so both major versions can read the model names.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MODX_API_MODE', true);
require ($argv[1] ?? __DIR__ . '/.sandbox/legacy') . '/index.php';
require_once MODX_CORE_PATH . 'model/modx/transport/modpackagebuilder.class.php';
$builder = new modPackageBuilder($modx);
$builder->createPackage('plandalf', '1.0.0', 'pl');
$builder->registerNamespace('plandalf', false, true, '{core_path}components/plandalf/');

foreach (['host' => 'admin.plandalf.dev', 'mode' => 'live', 'sitewide' => '0'] as $key => $value) {
    $setting = $modx->newObject('modSystemSetting');
    $setting->fromArray([
        'key' => 'plandalf.' . $key, 'namespace' => 'plandalf', 'area' => 'general',
        'xtype' => $key === 'sitewide' ? 'combo-boolean' : 'textfield', 'value' => $value,
    ], '', true);
    $builder->putVehicle($builder->createVehicle($setting, [
        xPDOTransport::UNIQUE_KEY => 'key',
        xPDOTransport::PRESERVE_KEYS => true,
        xPDOTransport::UPDATE_OBJECT => false,
    ]));
}

$element = [
    xPDOTransport::UNIQUE_KEY => 'name',
    xPDOTransport::PRESERVE_KEYS => false,
    xPDOTransport::UPDATE_OBJECT => true,
];
// MODX can keep elements after an uninstall that follows a reinstall. Without the files they do nothing.
$load = "if (!is_file(MODX_CORE_PATH . 'components/plandalf/Markup.php')) {\n    return '';\n}\nrequire_once MODX_CORE_PATH . 'components/plandalf/Markup.php';\n";
foreach ([
    'Checkout' => 'Buy button',
    'Embed' => 'Inline Checkout',
    'Timer' => 'Deadline timer. Set plandalf.host to your own shop host.',
] as $type => $description) {
    $snippet = $modx->newObject('modSnippet');
    $snippet->set('name', 'Plandalf' . $type);
    $snippet->set('description', $description);
    $snippet->setContent($load . "return \\Plandalf\\Markup::render('$type', \$scriptProperties, \$modx->getOption('plandalf.mode'));");
    $props = ['slug' => ['', $type === 'Timer' ? $description : 'Checkout slug']];
    if ($type === 'Checkout') {
        $props += [
            'label' => ['Buy now', 'Button text'],
            'class' => ['btn btn-primary', 'Button CSS classes'],
            'frame' => ['modal', 'modal, slideout, bottom or fullscreen'],
            'size' => ['', 'Checkout size'],
            'promo' => ['', 'Deadline timer slug to apply'],
        ];
    }
    if ($type === 'Timer') {
        $props['frame'] = ['inline', 'inline, bar or banner'];
    } else {
        $props['mode'] = ['', 'live, test or blank for the site default'];
    }
    $properties = [];
    foreach ($props as $name => [$value, $desc]) {
        $properties[] = compact('name', 'value', 'desc') + ['type' => 'textfield', 'options' => []];
    }
    $snippet->setProperties($properties);
    $builder->putVehicle($builder->createVehicle($snippet, $element));
}

$plugin = $modx->newObject('modPlugin');
$plugin->set('name', 'PlandalfScript');
$plugin->set('disabled', false);
$plugin->setContent($load . <<<'CODE'
if ($modx->event->name === 'OnWebPagePrerender' && $modx->resource
    && strpos($modx->resource->getOne('ContentType')->get('mime_type'), 'text/html') === 0) {
    $modx->resource->_output = \Plandalf\Markup::inject(
        $modx->resource->_output,
        $modx->getOption('plandalf.host', null, 'admin.plandalf.dev'),
        $modx->getOption('plandalf.sitewide', null, false)
    );
}
CODE);
$event = $modx->newObject('modPluginEvent');
$event->set('event', 'OnWebPagePrerender');
$events = [$event];
$plugin->addMany($events, 'PluginEvents');
$vehicle = $builder->createVehicle($plugin, $element + [
    xPDOTransport::RELATED_OBJECTS => true,
    xPDOTransport::RELATED_OBJECT_ATTRIBUTES => [
        'PluginEvents' => [
            xPDOTransport::UNIQUE_KEY => ['pluginid', 'event'],
            xPDOTransport::PRESERVE_KEYS => true,
            xPDOTransport::UPDATE_OBJECT => true,
        ],
    ],
]);
$vehicle->resolve('file', [
    'source' => __DIR__ . '/plandalf',
    'target' => "return MODX_CORE_PATH . 'components/';",
]);
$builder->putVehicle($vehicle);
$builder->setPackageAttributes([
    'license' => file_get_contents(__DIR__ . '/LICENSE'),
    'readme' => file_get_contents(__DIR__ . '/README.md'),
    'changelog' => file_get_contents(__DIR__ . '/CHANGELOG.md'),
]);
if (!$builder->pack()) {
    throw new RuntimeException('Could not pack the Extra');
}
copy(MODX_CORE_PATH . 'packages/' . $builder->getSignature() . '.transport.zip', __DIR__ . '/' . $builder->getSignature() . '.transport.zip');
