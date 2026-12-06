/**
 * Schedule panel (#381): show the embed only between a start and an end date.
 *
 * Dates are picked in the site timezone and saved without an offset, which
 * is how Embed_Schedule::parse_time() reads them. The editor always shows the
 * embed; the schedule applies on the front end.
 */
import { EPIcon } from './icons';
import { wrapFiltered } from './helper';

const { __ } = wp.i18n;
const { applyFilters } = wp.hooks;
const { Fragment } = wp.element;
const { dateI18n, getDate, getSettings } = wp.date;
const {
    PanelBody,
    ToggleControl,
    TextareaControl,
    TextControl,
    DateTimePicker,
    Dropdown,
    Button,
    BaseControl,
    Notice,
} = wp.components;

function formatDate(value) {
    if (!value) {
        return __('Not set', 'embedpress');
    }
    const formats = getSettings().formats || {};
    // The value has no offset and means site time: getDate() reads it that way.
    return dateI18n(formats.datetime || 'F j, Y g:i a', getDate(value));
}

function DateField({ label, help, value, onChange }) {
    return (
        <BaseControl label={label} help={help} className="ep-schedule-date">
            <div className="ep-schedule-date__row">
                <Dropdown
                    popoverProps={{ placement: 'left-start' }}
                    renderToggle={({ isOpen, onToggle }) => (
                        <Button variant="secondary" onClick={onToggle} aria-expanded={isOpen}>
                            {formatDate(value)}
                        </Button>
                    )}
                    renderContent={() => (
                        <div style={{ padding: '8px' }}>
                            <DateTimePicker
                                currentDate={value || undefined}
                                onChange={(date) => onChange(date || '')}
                                is12Hour={/a/i.test((getSettings().formats || {}).time || '')}
                            />
                        </div>
                    )}
                />
                {value && (
                    <Button variant="link" isDestructive onClick={() => onChange('')}>
                        {__('Clear', 'embedpress')}
                    </Button>
                )}
            </div>
        </BaseControl>
    );
}

export default function ScheduleControl({ attributes, setAttributes }) {
    const {
        scheduleEmbed,
        scheduleStart,
        scheduleEnd,
        scheduleBeforeMessage,
        scheduleAfterMessage,
        scheduleCountdown,
        scheduleAfterUrl,
    } = attributes;

    // Pro renders the countdown and the replacement embed (Schedule_Pro);
    // without Pro these show as upsell toggles.
    const isProPluginActive = !!(window.embedpressGutenbergData && window.embedpressGutenbergData.isProPluginActive);

    const endBeforeStart = scheduleStart && scheduleEnd && new Date(scheduleEnd) <= new Date(scheduleStart);

    return (
        <PanelBody
            title={<div className="ep-pannel-icon">{EPIcon} {__('Schedule', 'embedpress')}</div>}
            initialOpen={false}
        >
            <ToggleControl
                label={__('Schedule this embed', 'embedpress')}
                help={__('Show the embed only between the start and the end. The editor always shows it.', 'embedpress')}
                checked={!!scheduleEmbed}
                onChange={(value) => setAttributes({ scheduleEmbed: value })}
            />

            {scheduleEmbed && (
                <Fragment>
                    <DateField
                        label={__('Start', 'embedpress')}
                        help={__('Leave empty to show the embed right away.', 'embedpress')}
                        value={scheduleStart}
                        onChange={(value) => setAttributes({ scheduleStart: value })}
                    />
                    <DateField
                        label={__('End', 'embedpress')}
                        help={__('Leave empty to keep the embed visible.', 'embedpress')}
                        value={scheduleEnd}
                        onChange={(value) => setAttributes({ scheduleEnd: value })}
                    />

                    {endBeforeStart && (
                        <Notice status="warning" isDismissible={false}>
                            {__('The end is before the start, so the end is ignored.', 'embedpress')}
                        </Notice>
                    )}

                    {scheduleStart && (
                        <TextareaControl
                            label={__('Message before the start', 'embedpress')}
                            help={__('Leave empty to show when the embed will be available.', 'embedpress')}
                            value={scheduleBeforeMessage}
                            onChange={(value) => setAttributes({ scheduleBeforeMessage: value })}
                        />
                    )}
                    {scheduleEnd && (
                        <TextareaControl
                            label={__('Message after the end', 'embedpress')}
                            help={__('Leave empty to show "This content is no longer available."', 'embedpress')}
                            value={scheduleAfterMessage}
                            onChange={(value) => setAttributes({ scheduleAfterMessage: value })}
                        />
                    )}

                    {isProPluginActive ? (
                        <Fragment>
                            {scheduleStart && (
                                <ToggleControl
                                    label={__('Show a countdown before the start', 'embedpress')}
                                    checked={!!scheduleCountdown}
                                    onChange={(value) => setAttributes({ scheduleCountdown: value })}
                                />
                            )}
                            {scheduleEnd && (
                                <TextControl
                                    label={__('Show another embed after the end', 'embedpress')}
                                    help={__('Paste a URL, for example the replay video. It shows instead of the ended embed.', 'embedpress')}
                                    type="url"
                                    value={scheduleAfterUrl}
                                    onChange={(value) => setAttributes({ scheduleAfterUrl: value })}
                                />
                            )}
                        </Fragment>
                    ) : (
                        <Fragment>
                            {wrapFiltered(applyFilters('embedpress.togglePlaceholder', [], __('Show a countdown before the start', 'embedpress'), false))}
                            {wrapFiltered(applyFilters('embedpress.togglePlaceholder', [], __('Show another embed after the end', 'embedpress'), false))}
                        </Fragment>
                    )}

                    {wrapFiltered(applyFilters('embedpress.scheduleControllers', [], attributes, setAttributes))}
                </Fragment>
            )}
        </PanelBody>
    );
}
