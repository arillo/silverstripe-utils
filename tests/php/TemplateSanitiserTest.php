<?php
namespace Arillo\Utils\Tests;

use Arillo\Utils\TemplateSanitiser;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\View\ArrayData;

/**
 * Contract + render-path tests for the CVE-2026-54718 mitigation.
 *
 * The render-path tests are modelled on advancedworkflow's
 * testNotifyUsersTemplateDoesNotEvaluatePhp: plant a payload that writes a
 * marker file, render it, and assert the marker was never written. Unlike that
 * test — which relies on a patched framework — these prove the *sanitiser*
 * closes the hole, so they hold even on an unpatched SSTemplateParser.
 */
class TemplateSanitiserTest extends SapphireTest
{
    protected $usesDatabase = false;

    /** The confirmed modern RCE payload structure (double-quoted <%t default). */
    private const RCE = '<%t Foo.Bar "{${\'shell_exec\'(\'id\')}}" %>';

    public function testSanitiseNeutralisesModernTranslateTag()
    {
        $this->assertStringNotContainsString('<%', TemplateSanitiser::sanitise(self::RCE));
    }

    public function testSanitiseEncodesDelimitersToInertEntities()
    {
        $this->assertSame(
            '&lt;%t Foo.Bar "{${\'shell_exec\'(\'id\')}}" %&gt;',
            TemplateSanitiser::sanitise(self::RCE)
        );
    }

    public function testSanitiseNeutralisesLegacyTranslateTag()
    {
        $this->assertStringNotContainsString('<%', TemplateSanitiser::sanitise('<% _t("Foo.Bar") %>'));
    }

    public function testSanitiseNeutralisesControlBlocks()
    {
        $this->assertStringNotContainsString('<%', TemplateSanitiser::sanitise('<% if $X %>Z<% end_if %>'));
    }

    public function testSanitisePreservesVariableSyntax()
    {
        $this->assertSame('Hallo $FirstName, willkommen', TemplateSanitiser::sanitise('Hallo $FirstName, willkommen'));
    }

    public function testSanitiseIsIdempotent()
    {
        $once = TemplateSanitiser::sanitise(self::RCE);
        $this->assertSame($once, TemplateSanitiser::sanitise($once));
    }

    public function testFromStringStillRendersVariables()
    {
        $out = TemplateSanitiser::fromString('Hallo $FirstName!', new ArrayData(['FirstName' => 'Max']));
        $this->assertSame('Hallo Max!', trim($out));
    }

    public function testFromStringToleratesNull()
    {
        $this->assertSame('', trim(TemplateSanitiser::fromString(null, new ArrayData([]))));
    }

    public function testFromStringDoesNotExecuteModernPayload()
    {
        $marker = TEMP_PATH . '/sanitiser_rce_modern.txt';
        @unlink($marker);

        $payload = '<%t Foo "{${\'file_put_contents\'(\'' . $marker . '\',\'x\')}}" %>';
        TemplateSanitiser::fromString($payload, new ArrayData([]));

        $this->assertFileDoesNotExist($marker);
        @unlink($marker);
    }

    public function testFromStringDoesNotExecuteLegacyPayload()
    {
        $marker = TEMP_PATH . '/sanitiser_rce_legacy.txt';
        @unlink($marker);

        // Legacy vector: single-quote breakout in the <% _t() %> entity.
        $payload = '<% _t("a\'.file_put_contents(\'' . $marker . '\',\'x\').\'b") %>';
        TemplateSanitiser::fromString($payload, new ArrayData([]));

        $this->assertFileDoesNotExist($marker);
        @unlink($marker);
    }
}
