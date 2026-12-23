# Contao Row Wizard Date Picker

Ergänzt die Textspalten eines Contao-`rowWizard` um einen Datums- bzw. Zeitwähler und speichert den Wert als Zeitstempel.

Der Contao-Core fügt den Datumswähler und die Umwandlung in einen Zeitstempel in `DC_Table` nur beim Feld selbst hinzu, nicht bei den Spalten eines `rowWizard`. Dieses Bundle schliesst die Lücke, ohne ein Core-Template zu überschreiben.

## Voraussetzung

Contao 5.7 oder höher, inklusive Contao 6 (das Widget `rowWizard` gibt es ab Contao 5.7).

## Installation

```
composer require markocupic/contao-row-wizard-date-picker
```

## Verwendung

Es ist keine Konfiguration nötig. Berücksichtigt werden in allen Tabellen die Spalten eines `rowWizard`, die `'inputType' => 'text'` und in `eval` den `rgxp` `date`, `time` oder `datim` haben:

```php
$GLOBALS['TL_DCA']['tl_example']['fields']['dates'] = [
    'inputType' => 'rowWizard',
    'fields'    => [
        'date' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_example']['date'],
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'date'],
        ],
    ],
    'sql'       => 'blob NULL',
];
```

| `rgxp`  | Wähler          | Format des Textfelds          |
|---------|-----------------|-------------------------------|
| `date`  | Datum           | `dateFormat` (z. B. `d.m.Y`)  |
| `time`  | Zeit            | `timeFormat` (z. B. `H:i`)    |
| `datim` | Datum und Zeit  | `datimFormat` (z. B. `d.m.Y H:i`) |

## Verhalten

- Neben dem Textfeld erscheint ein Button, der den Datums- bzw. Zeitwähler des Browsers öffnet. Die Auswahl wird im Contao-Format ins Textfeld geschrieben.
- Das Textfeld bleibt bestehen und ist das einzige Feld, das übermittelt wird. Der Wert kann weiterhin von Hand eingegeben werden.
- Beim Speichern wird der Wert in einen Zeitstempel umgewandelt, leere Werte bleiben leer. Beim Laden wandelt der `rowWizard` den Zeitstempel wieder in das Contao-Format um.
- Der Wähler funktioniert auch in kopierten und neu hinzugefügten Zeilen.
- Spalten, die in `eval` bereits ein `data-controller` haben, werden nicht verändert.

## Funktionsweise für Entwickler

| Baustein                                                           | Aufgabe |
|--------------------------------------------------------------------|---------|
| `EventListener\DataContainer\AddDatePickerToRowWizardListener`     | `loadDataContainer`-Hook (Priorität `-100`). Hängt den Stimulus-Controller samt Typ, Format und Beschriftung als `data-`Attribute an die Spalte, ergänzt den Save-Callback `convertToTimestamp()` und bindet im Backend die Assets ein. |
| `assets/controllers/date_picker_controller.js`                     | Stimulus-Controller `crwdp--date-picker`. Fügt neben dem Textfeld einen Button und ein unsichtbares natives Eingabefeld (`date`, `time` oder `datetime-local`) ein und rechnet zwischen dem Contao-Format und dem Format des Browsers um. |
| `assets/styles/scss/styles.scss`                                   | Darstellung von Button und Eingabefeld. |
| `contao/languages/*/default.php`                                   | Beschriftungen `MSC.rowWizardDatePicker.date`, `.time` und `.datim`. |

Unterstützt werden die Zeichen des PHP-Datumsformats, die auch Contao zulässt: `d`, `j`, `m`, `n`, `Y`, `y`, `H`, `G`, `h`, `g`, `i`, `s`, `A` und `a`.

## Assets bauen

```
npm install
npm run build
```

Die gebauten Dateien liegen in `public/` und sind Teil des Repositorys. Die Dateinamen (`backend.js`, `backend.css`) sind im Listener hinterlegt, deshalb ist die Versionierung in `webpack.config.js` deaktiviert.
