<?php

namespace dokuwiki\plugin\channelupgrade\test;

use DokuWikiTest;

/**
 * @group plugin_channelupgrade
 * @group plugins
 */
class RemovedExtensionsTest extends DokuWikiTest
{
    /** @var array[] level => messages */
    protected $logged = [];

    /** @var \helper_plugin_channelupgrade */
    protected $helper;

    public function setUp(): void
    {
        $this->pluginsEnabled[] = 'channelupgrade';
        parent::setUp();
        $this->logged = [];
        $this->helper = plugin_load('helper', 'channelupgrade', true);
        $this->helper->setLogger(new class ($this->logged) {
            private $logged;

            public function __construct(array &$logged)
            {
                $this->logged = &$logged;
            }

            public function log($level, $message)
            {
                $this->logged[$level][] = $message;
            }
        });
        $this->helper->cleanUp();
        io_saveFile($this->helper->tgzdir . 'data/extensions.json', '[]');
    }

    public function tearDown(): void
    {
        $this->helper->cleanUp();
        parent::tearDown();
    }

    /**
     * Plan the deletion and run the extension check against a release whose data/deleted.files lists the given paths
     *
     * @param string[] $deleted
     */
    protected function check(array $deleted): void
    {
        io_saveFile($this->helper->tgzdir . 'data/deleted.files', "# removed\n" . implode("\n", $deleted) . "\n");
        io_saveFile($this->helper->tgzdir . 'VERSION', 'new');
        foreach (['planDeletion', 'checkExtensions'] as $name) {
            $method = new \ReflectionMethod($this->helper, $name);
            $method->setAccessible(true);
            $method->invoke($this->helper);
        }
    }

    public function testLosingTheActiveAuthPluginNeedsConfirmation(): void
    {
        $this->check(['lib/plugins/authplain/plugin.info.txt']);

        $this->assertTrue($this->helper->isBrokenPending());
        $this->assertCount(1, $this->logged['error']);
        $this->assertStringContainsString('<b>authplain</b>', $this->logged['error'][0]);
        $this->assertStringNotContainsString('<b>authplain</b>', implode($this->logged['notice']));
    }

    public function testLosingTheActiveTemplateNeedsConfirmation(): void
    {
        $this->check(['lib/tpl/dokuwiki/template.info.txt']);

        $this->assertTrue($this->helper->isBrokenPending());
        $this->assertStringContainsString('<b>template:dokuwiki</b>', $this->logged['error'][0]);
    }

    public function testOtherEnabledPluginIsOnlyAnnounced(): void
    {
        $this->check(['lib/plugins/info/plugin.info.txt']);

        $this->assertFalse($this->helper->isBrokenPending());
        $this->assertArrayNotHasKey('error', $this->logged);
        $this->assertCount(1, $this->logged['warning']);
        $this->assertStringContainsString('<b>info</b>', $this->logged['warning'][0]);
    }

    public function testDisabledPluginIsNotReported(): void
    {
        global $plugin_controller;
        $plugin_controller->disable('info');

        $this->check(['lib/plugins/info/plugin.info.txt']);

        $this->assertFalse($this->helper->isBrokenPending());
        $this->assertStringNotContainsString('<b>info</b>', implode(array_merge(...array_values($this->logged))));
    }
}
