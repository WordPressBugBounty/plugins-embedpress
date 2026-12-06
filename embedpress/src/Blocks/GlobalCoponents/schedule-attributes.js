/**
 * Embed schedule attributes (#381), shared by every block that shows the
 * Schedule panel. All are off or empty by default, and none is used by any
 * block's save(), so adding them leaves saved markup unchanged.
 *
 * Mirrored in PHP by BlockManager::get_schedule_attributes() and read by
 * EmbedPress\Includes\Classes\Embed_Schedule::filter_block().
 */
const scheduleAttributes = {
    scheduleEmbed: {
        type: 'boolean',
        default: false,
    },
    // Local site time, as DateTimePicker saves it: "2026-12-01T10:00:00".
    scheduleStart: {
        type: 'string',
        default: '',
    },
    scheduleEnd: {
        type: 'string',
        default: '',
    },
    scheduleBeforeMessage: {
        type: 'string',
        default: '',
    },
    scheduleAfterMessage: {
        type: 'string',
        default: '',
    },
    // Pro: a countdown before the start, and another embed after the end.
    scheduleCountdown: {
        type: 'boolean',
        default: false,
    },
    scheduleAfterUrl: {
        type: 'string',
        default: '',
    },
};

export default scheduleAttributes;
