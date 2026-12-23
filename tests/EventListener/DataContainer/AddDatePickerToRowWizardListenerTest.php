<?php

declare(strict_types=1);

/*
 * This file is part of Contao Row Wizard Date Picker.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-row-wizard-date-picker
 */

namespace Markocupic\ContaoRowWizardDatePicker\Tests\EventListener\DataContainer;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\Date;
use Contao\TestCase\ContaoTestCase;
use Markocupic\ContaoRowWizardDatePicker\EventListener\DataContainer\AddDatePickerToRowWizardListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddDatePickerToRowWizardListenerTest extends ContaoTestCase
{
    private const FORMATS = [
        'date' => 'd.m.Y',
        'time' => 'H:i',
        'datim' => 'd.m.Y H:i',
    ];

    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();

        date_default_timezone_set('Europe/Zurich');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        unset($GLOBALS['TL_DCA'], $GLOBALS['TL_JAVASCRIPT'], $GLOBALS['TL_CSS']);

        parent::tearDown();
    }

    public function testAddsTheDatePickerToTheDateColumnsOfARowWizard(): void
    {
        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
                    'time' => ['inputType' => 'text', 'eval' => ['rgxp' => 'time']],
                    'datim' => ['inputType' => 'text', 'eval' => ['rgxp' => 'datim', 'mandatory' => true]],
                ],
            ],
        ];

        $this->getListener()('tl_example');

        $columns = $GLOBALS['TL_DCA']['tl_example']['fields']['dates']['fields'];

        foreach (self::FORMATS as $rgxp => $format) {
            $eval = $columns[$rgxp]['eval'];

            $this->assertSame('crwdp--date-picker', $eval['data-controller']);
            $this->assertSame($rgxp, $eval['data-crwdp--date-picker-type-value']);
            $this->assertSame($format, $eval['data-crwdp--date-picker-format-value']);
            $this->assertSame('MSC.rowWizardDatePicker.'.$rgxp, $eval['data-crwdp--date-picker-label-value']);
            $this->assertCount(1, $columns[$rgxp]['save_callback']);
        }

        // Existing eval settings are kept
        $this->assertTrue($columns['datim']['eval']['mandatory']);
    }

    public function testTheSaveCallbackConvertsTheValueToATimestamp(): void
    {
        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
                ],
            ],
        ];

        $this->getListener()('tl_example');

        $saveCallback = $GLOBALS['TL_DCA']['tl_example']['fields']['dates']['fields']['date']['save_callback'][0];

        $this->assertSame(mktime(0, 0, 0, 12, 6, 2026), $saveCallback('06.12.2026'));
        $this->assertSame('', $saveCallback(''));
    }

    public function testKeepsExistingSaveCallbacks(): void
    {
        $existingCallback = static fn (mixed $value): mixed => $value;

        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date'], 'save_callback' => [$existingCallback]],
                ],
            ],
        ];

        $this->getListener()('tl_example');

        $saveCallbacks = $GLOBALS['TL_DCA']['tl_example']['fields']['dates']['fields']['date']['save_callback'];

        $this->assertCount(2, $saveCallbacks);
        $this->assertSame($existingCallback, $saveCallbacks[0]);
    }

    public function testDoesNotChangeOtherColumnsAndFields(): void
    {
        $fields = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    // No date/time regular expression
                    'number' => ['inputType' => 'text', 'eval' => ['rgxp' => 'natural']],
                    'title' => ['inputType' => 'text'],
                    // Not a text field
                    'select' => ['inputType' => 'select', 'eval' => ['rgxp' => 'date']],
                    // The column already has a Stimulus controller
                    'custom' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date', 'data-controller' => 'foo--bar']],
                ],
            ],
            // Not a row wizard
            'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
            // A row wizard without columns
            'empty' => ['inputType' => 'rowWizard'],
        ];

        $GLOBALS['TL_DCA']['tl_example']['fields'] = $fields;

        $this->getListener()('tl_example');

        $this->assertSame($fields, $GLOBALS['TL_DCA']['tl_example']['fields']);
        $this->assertArrayNotHasKey('TL_JAVASCRIPT', $GLOBALS);
        $this->assertArrayNotHasKey('TL_CSS', $GLOBALS);
    }

    public function testDoesNothingIfTheTableHasNoFields(): void
    {
        $this->getListener()('tl_missing');

        $this->assertArrayNotHasKey('TL_DCA', $GLOBALS);
    }

    public function testIsIdempotent(): void
    {
        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
                ],
            ],
        ];

        $listener = $this->getListener();
        $listener('tl_example');
        $listener('tl_example');

        $this->assertCount(1, $GLOBALS['TL_DCA']['tl_example']['fields']['dates']['fields']['date']['save_callback']);
    }

    public function testAddsTheAssetsInTheBackEnd(): void
    {
        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
                ],
            ],
        ];

        $this->getListener(true)('tl_example');

        $this->assertSame(
            'bundles/markocupiccontaorowwizarddatepicker/backend.js|static',
            $GLOBALS['TL_JAVASCRIPT']['markocupic_contao_row_wizard_date_picker'],
        );

        $this->assertSame(
            'bundles/markocupiccontaorowwizarddatepicker/backend.css|static',
            $GLOBALS['TL_CSS']['markocupic_contao_row_wizard_date_picker'],
        );
    }

    public function testDoesNotAddTheAssetsOutsideOfTheBackEnd(): void
    {
        $GLOBALS['TL_DCA']['tl_example']['fields'] = [
            'dates' => [
                'inputType' => 'rowWizard',
                'fields' => [
                    'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
                ],
            ],
        ];

        // Front end request
        $this->getListener(false)('tl_example');

        $this->assertArrayNotHasKey('TL_JAVASCRIPT', $GLOBALS);
        $this->assertArrayNotHasKey('TL_CSS', $GLOBALS);

        // No request (e.g. on the command line)
        unset($GLOBALS['TL_DCA']['tl_example']['fields']['dates']['fields']['date']['eval']['data-controller']);

        $this->getListener(null)('tl_example');

        $this->assertArrayNotHasKey('TL_JAVASCRIPT', $GLOBALS);
        $this->assertArrayNotHasKey('TL_CSS', $GLOBALS);
    }

    public function testConvertsDatesAndTimesToTimestamps(): void
    {
        $this->assertSame(mktime(0, 0, 0, 12, 6, 2026), AddDatePickerToRowWizardListener::convertToTimestamp('06.12.2026', 'd.m.Y'));
        $this->assertSame(mktime(18, 30, 0, 1, 9, 2027), AddDatePickerToRowWizardListener::convertToTimestamp('09.01.2027 18:30', 'd.m.Y H:i'));
        $this->assertSame(mktime(7, 5, 0, 1, 1, 1970), AddDatePickerToRowWizardListener::convertToTimestamp('07:05', 'H:i'));
    }

    public function testDoesNotConvertEmptyAndNonStringValues(): void
    {
        $this->assertSame('', AddDatePickerToRowWizardListener::convertToTimestamp('', 'd.m.Y'));
        $this->assertNull(AddDatePickerToRowWizardListener::convertToTimestamp(null, 'd.m.Y'));
        $this->assertSame(1796511600, AddDatePickerToRowWizardListener::convertToTimestamp(1796511600, 'd.m.Y'));
    }

    public function testThrowsAnExceptionIfTheValueDoesNotMatchTheFormat(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid date or time "foobar" (expected format: "d.m.Y").');

        AddDatePickerToRowWizardListener::convertToTimestamp('foobar', 'd.m.Y');
    }

    /**
     * @param bool|null $isBackendRequest null = there is no request
     */
    private function getListener(bool|null $isBackendRequest = null): AddDatePickerToRowWizardListener
    {
        $dateAdapter = $this->mockAdapter(['getFormatFromRgxp']);
        $dateAdapter
            ->method('getFormatFromRgxp')
            ->willReturnCallback(static fn (string $rgxp): string => self::FORMATS[$rgxp])
        ;

        $requestStack = new RequestStack();

        if (null !== $isBackendRequest) {
            $requestStack->push(new Request());
        }

        $scopeMatcher = $this->createMock(ScopeMatcher::class);
        $scopeMatcher
            ->method('isBackendRequest')
            ->willReturn(true === $isBackendRequest)
        ;

        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        return new AddDatePickerToRowWizardListener(
            $this->mockContaoFramework([Date::class => $dateAdapter]),
            $requestStack,
            $scopeMatcher,
            $translator,
        );
    }
}
