<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

/**
 * Router of the built-in server of PHP that shows the examples of
 * `tests/fixtures/examples/` with the code of this working copy: the templates,
 * the scripts of `resources/js/` and the processor of the package. Start it with
 * `composer examples` and open http://127.0.0.1:8765.
 *
 * - `/`: the list of the examples.
 * - `/{code}`: an example (`/chips`). A form that is sent is processed, and the
 *   page shows it again with its errors, and the processed data.
 * - `/browser/{name}`: a form of `tests/fixtures/browser/`, which the tests of
 *   the browser use for what the examples do not show (the widgets inside the
 *   elements with a rule), as an example is shown.
 * - `/js/{file}`: the scripts of the package.
 * - `/api/playground/form/{code}`: the data that the cascade example asks for.
 */

use Derafu\Array\ArrayReader;
use Derafu\ExamplesForm\Example;
use Derafu\ExamplesForm\SessionCsrfTokenManager;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\ProcessResultInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Factory\FormFactory;
use Derafu\TestsForm\Fixture\FormTestContainer;
use GuzzleHttp\Psr7\ServerRequest;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$path = parse_url(is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

/**
 * Escapes a text for HTML.
 */
$e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);

/**
 * Sends a response that is not a page of an example and ends.
 */
$send = static function (int $status, string $type, string $body): never {
    http_response_code($status);
    header('Content-Type: ' . $type);
    echo $body;
    exit;
};

// The scripts of the package.
if (preg_match('#^/js/([a-z-]+\.js)$#', $path, $matches) === 1) {
    $file = $root . '/resources/js/' . $matches[1];
    is_file($file)
        ? $send(200, 'text/javascript; charset=utf-8', (string) file_get_contents($file))
        : $send(404, 'text/plain; charset=utf-8', 'Script not found.');
}

Example::setFormFactory(new FormFactory());

/**
 * The example of a code, or a 404 when there is none.
 */
$find = static function (string $code) use ($send, $root): Example {
    if (preg_match('#^browser/([a-z_]+)$#', $code, $matches) === 1) {
        $file = $root . '/tests/fixtures/browser/' . $matches[1] . '.json';
        is_file($file) || $send(404, 'text/plain; charset=utf-8', sprintf('Form "%s" not found.', $matches[1]));

        return new Example($file);
    }

    try {
        return Example::find($code);
    } catch (InvalidArgumentException) {
        $send(404, 'text/plain; charset=utf-8', sprintf('Example "%s" not found.', $code));
    }
};

// The data that the cascade example asks for: the choices of a field for the
// value of the field that it depends on.
if (preg_match('#^/api/playground/form/([a-z_]+)$#', $path, $matches) === 1) {
    $form = $find($matches[1])->getForm();
    $resources = ['provincias' => ['provincia', 'region'], 'comunas' => ['comuna', 'provincia']];
    $resource = is_string($_GET['resource'] ?? null) ? $_GET['resource'] : '';
    if (!isset($resources[$resource])) {
        $send(404, 'application/json', (string) json_encode(['error' => 'Resource not found.']));
    }
    [$field, $parent] = $resources[$resource];
    $choices = ArrayReader::fromArray($form->getField($field)?->getControl()->getOptions() ?? [])
        ->getMap('cascade.choices') ?? [];
    $value = is_string($_GET[$parent] ?? null) ? $_GET[$parent] : '';
    $send(200, 'application/json', (string) json_encode($choices[$value] ?? [], JSON_UNESCAPED_UNICODE));
}

session_start();
$container = new FormTestContainer(csrfTokenManager: new SessionCsrfTokenManager());
$renderer = $container->getFormRenderer();

/**
 * Draws a form as `form.html.twig` does, with the buttons to send it: one that
 * lets the browser validate it first, and one that sends it as it is, to see
 * the errors of the server.
 */
$renderForm = static fn (FormRendererInterface $renderer, FormInterface $form): string =>
    $renderer->renderStart($form)
    . $renderer->renderGlobalErrors($form)
    . $renderer->renderElement($form->getUiSchema(), $form)
    . $renderer->renderCaptcha($form)
    . $renderer->renderCsrf($form)
    . '<div class="d-flex gap-2 mt-4">'
    . '<button type="submit" class="btn btn-primary">Submit</button>'
    . '<button type="submit" class="btn btn-outline-secondary" formnovalidate>Submit without the validation of the browser</button>'
    . '</div>'
    . $renderer->renderEnd($form);

/**
 * Writes a value as JSON, to be read.
 */
$json = static fn (mixed $value): string => (string) json_encode(
    $value,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
);

/**
 * Draws the result of the processing of a form.
 */
$renderResult = static function (ProcessResultInterface $result) use ($e, $json): string {
    $status = $result->isValid()
        ? '<div class="alert alert-success">The data is valid.</div>'
        : '<div class="alert alert-danger">The data has errors.</div>';

    return $status
        . '<h2 class="h5">Errors, by path</h2><pre class="bg-body-tertiary p-3">' . $e($json($result->getErrors())) . '</pre>'
        . ($result->getFormErrors() !== []
            ? '<h2 class="h5">Errors of the form</h2><pre class="bg-body-tertiary p-3">' . $e($json($result->getFormErrors())) . '</pre>'
            : '')
        . '<h2 class="h5">Processed data</h2><pre class="bg-body-tertiary p-3">' . $e($json($result->getProcessedData())) . '</pre>';
};

/**
 * Draws a value as JSON in a block.
 */
$renderJson = static fn (mixed $value): string =>
    '<pre class="bg-body-tertiary p-3"><code>' . $e($json($value)) . '</code></pre>';

/**
 * Draws tabs, the first one open.
 *
 * @param array<string, array{string, string}> $tabs The title and the content of
 * each tab, by its id.
 * @return string The HTML of the tabs.
 */
function renderTabs(array $tabs): string
{
    $e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);
    $nav = '<ul class="nav nav-tabs mb-4" role="tablist">';
    $panes = '<div class="tab-content">';
    $first = true;
    foreach ($tabs as $id => [$title, $content]) {
        $nav .= '<li class="nav-item" role="presentation"><button type="button" class="nav-link' . ($first ? ' active' : '') . '"'
            . ' data-bs-toggle="tab" data-bs-target="#tab-' . $e($id) . '" role="tab">' . $e($title) . '</button></li>';
        $panes .= '<div class="tab-pane fade' . ($first ? ' show active' : '') . '" id="tab-' . $e($id) . '" role="tabpanel">' . $content . '</div>';
        $first = false;
    }

    return $nav . '</ul>' . $panes . '</div>';
}

$code = trim($path, '/');
if ($code === '') {
    $title = 'Examples of derafu/form';
    $body = '<h1 class="h3 mb-4">' . $e($title) . '</h1><div class="list-group">';
    foreach (Example::all() as $example) {
        $body .= '<a class="list-group-item list-group-item-action" href="/' . $e($example->getCode()) . '">'
            . '<strong>' . $e($example->getName()) . '</strong> <span class="text-muted">' . $e($example->getId()) . '</span>'
            . '<div class="small text-muted">' . $e($example->getDescription() ?? '') . '</div></a>';
    }
    $body .= '</div>';
} else {
    $example = $find($code);
    $form = $example->getForm();
    $result = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        // The fields and the files of the submission, as PSR-7 gives them: a
        // file is an uploaded file in the place of its field, also inside an
        // object (`companyProfile[logo]`), where `$_FILES` has a shape of its own.
        $request = ServerRequest::fromGlobals();
        $parsedBody = $request->getParsedBody();
        $result = $container->getFormDataProcessor()->process($form, array_replace_recursive(
            is_array($parsedBody) ? $parsedBody : [],
            $request->getUploadedFiles()
        ));
        $form = $result->getForm();
    }

    // The definition of the form of the example, as JSON Forms reads it.
    $definition = $example->getForm()->toJsonFormDefinition();

    $title = $example->getName();
    // A form of the tests of the browser is not among the examples.
    $isExample = !str_starts_with($code, 'browser/');
    $previous = $isExample ? $example->getPrevious() : null;
    $next = $isExample ? $example->getNext() : null;
    $body = '<nav class="d-flex justify-content-between mb-4">'
        . '<a href="/">All the examples</a><span>'
        . ($previous !== null ? '<a href="/' . $e($previous->getCode()) . '">&larr; ' . $e($previous->getName()) . '</a>' : '')
        . ($previous !== null && $next !== null ? ' | ' : '')
        . ($next !== null ? '<a href="/' . $e($next->getCode()) . '">' . $e($next->getName()) . ' &rarr;</a>' : '')
        . '</span></nav>'
        . '<h1 class="h3">' . $e($title) . ' <span class="text-muted fs-6">' . $e($example->getId()) . '</span></h1>'
        . '<p class="lead">' . $e($example->getDescription() ?? '') . '</p>'
        . renderTabs([
            'form' => [
                'Form',
                '<div class="row g-4"><div class="col-lg-8">' . $renderForm($renderer, $form) . '</div>'
                . '<div class="col-lg-4">' . ($result !== null ? $renderResult($result) : '<p class="text-muted">Send the form to see the errors and the data that the server gives.</p>') . '</div></div>',
            ],
            'input' => ['Input', $renderJson($example->getData()['form'] ?? null)],
            'schema' => ['Schema', $renderJson($definition['schema'])],
            'uischema' => ['UI Schema', $renderJson($definition['uischema'])],
            'data' => ['Data', $renderJson($definition['data'])],
        ]);
}

$cdn = 'https://cdn.jsdelivr.net/npm';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?></title>
    <script>
        // The color mode of the page: the one chosen below, or the one of the system.
        (() => {
            const chosen = localStorage.getItem('derafu-form-examples-mode') ?? 'auto';
            const dark = chosen === 'dark' || (chosen === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
        })();
    </script>
    <link rel="stylesheet" href="<?= $cdn ?>/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="<?= $cdn ?>/summernote@0.9.0/dist/summernote-bs5.min.css">
    <link rel="stylesheet" href="<?= $cdn ?>/jsoneditor@10.4.3/dist/jsoneditor.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="<?= $cdn ?>/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= $cdn ?>/summernote@0.9.0/dist/summernote-bs5.min.js"></script>
    <script src="<?= $cdn ?>/jsoneditor@10.4.3/dist/jsoneditor.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/notyf/3.10.0/notyf.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/notyf/3.10.0/notyf.min.js"></script>
    <!-- The actions of the inputs (show, generate and copy) call FormFields and UI of derafu-js. -->
    <script src="<?= $cdn ?>/derafu-js@0.1.4/src/utils.js"></script>
    <script src="<?= $cdn ?>/derafu-js@0.1.4/src/ui.js"></script>
    <script src="<?= $cdn ?>/derafu-js@0.1.4/src/form/fields.js"></script>
</head>
<body>
<main class="container my-4">
<div class="d-flex justify-content-end mb-2">
    <select id="color-mode" class="form-select form-select-sm w-auto" aria-label="Color mode">
        <option value="auto">Mode of the system</option>
        <option value="light">Light</option>
        <option value="dark">Dark</option>
    </select>
</div>
<?= $body ?>
</main>
<script type="module">
    import { CollectionWidget } from '/js/collection-widget.js';
    import { ChipsInput } from '/js/chips-input.js';
    import { CheckboxesWidget } from '/js/checkboxes-widget.js';
    import { RangeInput } from '/js/range-input.js';
    import { UiSchemaRules } from '/js/ui-schema-rules.js';
    import { UiSchemaCascade } from '/js/ui-schema-cascade.js';
    import { InvalidReveal } from '/js/invalid-reveal.js';
    import { initHtmlEditor } from '/js/html-editor.js';
    import { initJsonEditor } from '/js/json-editor.js';

    // The buttons that the server draws call them.
    window.CollectionWidget = CollectionWidget;
    window.ChipsInput = ChipsInput;

    const mode = document.getElementById('color-mode');
    mode.value = localStorage.getItem('derafu-form-examples-mode') ?? 'auto';
    mode.addEventListener('change', () => {
        localStorage.setItem('derafu-form-examples-mode', mode.value);
        location.reload();
    });

    // On DOMContentLoaded, as a page does: Bootstrap gives its plugins to jQuery
    // then (the tooltips that Summernote uses).
    document.addEventListener('DOMContentLoaded', () => {
        CollectionWidget.init();
        ChipsInput.init();
        CheckboxesWidget.init();
        RangeInput.init();
        UiSchemaRules.init();
        UiSchemaCascade.init();
        InvalidReveal.init();
        initHtmlEditor();
        initJsonEditor();
    });
</script>
</body>
</html>
