import React, { useState } from 'react';

const { __ } = wp.i18n;

// Static, made-up figures for the locked teaser. They are not the site's
// data: Pro components (and the real numbers) are never rendered for
// non-Pro users, see the note in ProOverlay below.
const TEASER_ROWS = {
    utm: [
        ['www.google.com', '2,184', '312', '14.3%'],
        ['l.facebook.com', '968', '171', '17.7%'],
        ['newsletter.example.com', '645', '98', '15.2%'],
        ['www.linkedin.com', '512', '64', '12.5%'],
        ['t.co', '388', '57', '14.7%'],
        ['www.bing.com', '276', '41', '14.9%'],
    ],
    embeds: [
        ['Product Tour', 'YouTube', '3,412', '486', '9,870'],
        ['Getting Started Guide', 'PDF', '2,206', '341', '6,512'],
        ['Customer Story', 'Vimeo', '1,734', '228', '4,903'],
        ['Podcast Episode 12', 'Spotify', '1,102', '149', '3,276'],
        ['Pricing Sheet', 'Google Docs', '918', '117', '2,740'],
        ['Office Location', 'Google Maps', '402', '38', '1,215'],
    ],
};

const TEASER_COLUMNS = {
    utm: ['Traffic Source', 'Views', 'Clicks', 'CTR'],
    embeds: ['Page Title', 'Source', 'Views', 'Clicks', 'Impressions'],
};

const TEASER_COUNTRIES = [
    ['United States', 82], ['United Kingdom', 54], ['Germany', 41],
    ['India', 36], ['Canada', 27], ['Australia', 19],
];

function ProTeaserPreview({ preview }) {
    if (preview === 'donut') {
        return (
            <div className="ep-pro-teaser-donut">
                <svg viewBox="0 0 120 120" width="200" height="200">
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#eceef4" strokeWidth="16" />
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#5b4e96" strokeWidth="16"
                        strokeDasharray="171 276" transform="rotate(-90 60 60)" />
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#7b6fd0" strokeWidth="16"
                        strokeDasharray="80 276" strokeDashoffset="-174" transform="rotate(-90 60 60)" />
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#a89ff0" strokeWidth="16"
                        strokeDasharray="18 276" strokeDashoffset="-257" transform="rotate(-90 60 60)" />
                </svg>
                <div className="ep-pro-teaser-legend">
                    <span><i style={{ background: '#5b4e96' }} />Desktop 62%</span>
                    <span><i style={{ background: '#7b6fd0' }} />Mobile 30%</span>
                    <span><i style={{ background: '#a89ff0' }} />Tablet 8%</span>
                </div>
            </div>
        );
    }

    if (preview === 'chart') {
        return (
            <div className="ep-pro-teaser-chart">
                <svg viewBox="0 0 600 220" preserveAspectRatio="none" width="100%" height="260">
                    {[40, 90, 140, 190].map((y) => (
                        <line key={y} x1="0" x2="600" y1={y} y2={y} stroke="#eceef4" strokeWidth="1" />
                    ))}
                    <path d="M0 170 C60 150 90 160 140 130 S240 120 290 95 S380 110 430 70 S520 60 600 40 L600 220 L0 220Z" fill="#5b4e96" opacity="0.12" />
                    <path d="M0 170 C60 150 90 160 140 130 S240 120 290 95 S380 110 430 70 S520 60 600 40" fill="none" stroke="#5b4e96" strokeWidth="3" />
                    <path d="M0 195 C70 185 110 190 160 175 S260 170 310 155 S400 165 450 140 S540 135 600 120" fill="none" stroke="#e8603f" strokeWidth="3" />
                </svg>
            </div>
        );
    }

    if (preview === 'bars') {
        return (
            <div className="ep-pro-teaser-bars">
                {TEASER_COUNTRIES.map(([name, share]) => (
                    <div className="ep-pro-teaser-bar-row" key={name}>
                        <span className="ep-pro-teaser-bar-label">{name}</span>
                        <span className="ep-pro-teaser-bar"><span style={{ width: `${share}%` }} /></span>
                        <span className="ep-pro-teaser-bar-value">{share * 37}</span>
                    </div>
                ))}
            </div>
        );
    }

    // Tables: 'utm' or 'embeds'.
    const columns = TEASER_COLUMNS[preview] || TEASER_COLUMNS.embeds;
    const rows = TEASER_ROWS[preview] || TEASER_ROWS.embeds;
    return (
        <table className="ep-pro-teaser-table">
            <thead>
                <tr>{columns.map((c) => <th key={c}>{c}</th>)}</tr>
            </thead>
            <tbody>
                {rows.map((row) => (
                    <tr key={row[0]}>{row.map((cell, i) => <td key={i}>{cell}</td>)}</tr>
                ))}
            </tbody>
        </table>
    );
}

export default function ProOverlay({ children, showOverlay = true, preview = 'embeds', title = '' }) {
    const [showProModal, setShowProModal] = useState(false);

    // Check if pro is active from global data
    const isProActive = window.embedpressAnalyticsData?.isProActive || false;

    // If pro is active, just render children without overlay
    if (isProActive || !showOverlay) {
        return children;
    }

    const handleCloseModal = () => {
        setShowProModal(false);
    };

    const handleUpgradeClick = () => {
        window.open('https://wpdeveloper.com/in/upgrade-embedpress', '_blank');
        setShowProModal(false);
    };

    return (
        <div className="ep-pro-section-wrapper">
            {/*
              * Pro content is NOT rendered for non-Pro users.
              *
              * This used to render {children} and lay the overlay on top, so
              * the Pro charts, map and tables were fully mounted in the DOM
              * and became visible to anyone who removed one div in devtools.
              * The children stay unmounted; a blurred preview built from
              * made-up figures (ProTeaserPreview) shows what the section
              * looks like, like the teaser in the embed details modal.
              */}
            <div className="ep-pro-teaser">
                <div className="ep-pro-teaser-preview" aria-hidden="true">
                    <ProTeaserPreview preview={preview} />
                </div>

                <div className="ep-pro-teaser-cta">
                    <span className="ep-pro-teaser-badge">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="4" y="11" width="16" height="10" rx="2" stroke="currentColor" strokeWidth="2.2" />
                            <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
                        </svg>
                        {__('Pro', 'embedpress')}
                    </span>
                    {title && <p className="ep-pro-teaser-title">{title}</p>}
                    <button type="button" className="ep-unlock-btn ep-unlock-btn-primary" onClick={handleUpgradeClick}>
                        {__('Unlock Premium Features', 'embedpress')}
                    </button>
                    <button type="button" className="ep-pro-teaser-more" onClick={() => setShowProModal(true)}>
                        {__("See what's included", 'embedpress')}
                    </button>
                </div>
            </div>

            {/* Pro Modal */}
            {showProModal && (
                <div className="ep-modal-overlay" onClick={handleCloseModal}>
                    <div className="ep-modal-content ep-analytics-pro-modal" onClick={(e) => e.stopPropagation()}>
                        <button
                            className="ep-modal-close"
                            onClick={handleCloseModal}
                            aria-label={__('Close modal', 'embedpress')}
                        >
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                            </svg>
                        </button>

                        <div className="ep-modal-header">
                            <div className="ep-embedpress-logo">

                                <svg id="EmbedPress" xmlns="http://www.w3.org/2000/svg" width="218.97" height="50.864" viewBox="0 0 218.97 50.864">
                                    <path id="Path_1" data-name="Path 1" d="M0,0V9.811H2.84V2.84H9.788V0Z" fill="#9595c1" />
                                    <g id="Group_2" data-name="Group 2" transform="translate(0.075 6.39)">
                                        <g id="Group_1" data-name="Group 1" transform="translate(70.34 9.594)">
                                            <path id="Path_2" data-name="Path 2" d="M300,86.009V68.1h12.581v3.028h-9.06V75.4h8.872v3.028h-8.872v4.554h9.06v3.028Z" transform="translate(-300 -68.1)" fill="#25396f" />
                                            <path id="Path_3" data-name="Path 3" d="M382.577,101.391V93.223a2.025,2.025,0,0,0-2.183-2.3,3.719,3.719,0,0,0-2.911,1.62l-.023.047v8.825h-3.122V93.246a2.025,2.025,0,0,0-2.183-2.3,3.725,3.725,0,0,0-2.911,1.643l-.047.047v8.779h-3.1V88.529h3.1v2.159l.352-.516a5.557,5.557,0,0,1,4.178-1.972,3.328,3.328,0,0,1,3.5,2.277l.117.4.211-.352a5.4,5.4,0,0,1,4.389-2.324c2.418,0,3.709,1.314,3.709,3.8v9.389Z" transform="translate(-350.585 -83.482)" fill="#25396f" />
                                            <path id="Path_4" data-name="Path 4" d="M468.194,86.338a5.014,5.014,0,0,1-3.943-1.948l-.352-.446v2.066h-3.1V68.1h3.1v7.135l.352-.446a4.88,4.88,0,0,1,3.943-1.948c3.4,0,5.68,2.723,5.68,6.783S471.644,86.338,468.194,86.338Zm-1.1-10.821a4.1,4.1,0,0,0-3.169,1.62l-.023.047V82l.023.047a4.122,4.122,0,0,0,3.145,1.573c2.136,0,3.568-1.62,3.568-4.037C470.682,77.16,469.226,75.517,467.09,75.517Z" transform="translate(-423.057 -68.1)" fill="#25396f" />
                                            <path id="Path_5" data-name="Path 5" d="M532.677,101.643a6.772,6.772,0,0,1-.211-13.543c3.849,0,6.455,2.864,6.455,7.112v.563h-9.882l.023.211a3.771,3.771,0,0,0,4.014,3.239,5.917,5.917,0,0,0,3.5-1.221l1.314,1.925A7.907,7.907,0,0,1,532.677,101.643Zm-.211-11.149a3.378,3.378,0,0,0-3.474,3.1l-.023.211h6.971l-.023-.211A3.246,3.246,0,0,0,532.466,90.494Z" transform="translate(-472.8 -83.406)" fill="#25396f" />
                                            <path id="Path_6" data-name="Path 6" d="M596.18,86.338c-3.45,0-5.68-2.652-5.68-6.76,0-4.061,2.277-6.783,5.68-6.783a4.98,4.98,0,0,1,3.943,1.948l.352.446V68.1H603.6V86.033h-3.122V83.967l-.352.446A5.025,5.025,0,0,1,596.18,86.338Zm1.056-10.821c-2.089,0-3.544,1.667-3.544,4.061,0,2.371,1.455,4.037,3.544,4.037a3.988,3.988,0,0,0,3.192-1.6l.023-.047V77.16l-.023-.047A3.954,3.954,0,0,0,597.236,75.517Z" transform="translate(-522.314 -68.1)" fill="#25396f" />
                                            <path id="Path_7" data-name="Path 7" d="M659.6,86.009V68.1h8.38c4.108,0,5.962,2.864,5.962,5.7s-1.831,5.7-5.962,5.7h-4.859v6.5Zm3.521-9.553h4.342a2.674,2.674,0,0,0,2.887-2.676,2.636,2.636,0,0,0-2.887-2.676h-4.342Z" transform="translate(-575.195 -68.1)" fill="#25396f" />
                                            <path id="Path_8" data-name="Path 8" d="M730.6,101.391V88.529h3.1v2.183l.352-.446a5.6,5.6,0,0,1,3.873-2.066v2.981a6.846,6.846,0,0,0-.775-.047,4.611,4.611,0,0,0-3.427,1.6l-.024.047v8.614Z" transform="translate(-629.53 -83.482)" fill="#25396f" />
                                            <path id="Path_9" data-name="Path 9" d="M774.377,101.643a6.772,6.772,0,0,1-.211-13.543c3.849,0,6.455,2.864,6.455,7.112v.563h-9.882l.023.211a3.771,3.771,0,0,0,4.014,3.239,5.971,5.971,0,0,0,3.5-1.221l1.314,1.925A7.951,7.951,0,0,1,774.377,101.643Zm-.235-11.149a3.378,3.378,0,0,0-3.474,3.1l-.023.211h6.971l-.023-.211A3.232,3.232,0,0,0,774.143,90.494Z" transform="translate(-657.768 -83.406)" fill="#25396f" />
                                            <path id="Path_10" data-name="Path 10" d="M836.78,101.8a8.763,8.763,0,0,1-5.68-1.9l1.291-2.112a7.911,7.911,0,0,0,4.53,1.713c1.526,0,2.418-.61,2.418-1.62,0-1.033-1.314-1.291-2.864-1.6-2.23-.446-5.023-1.009-5.023-4.014,0-1.925,1.643-3.967,5.234-3.967a8.385,8.385,0,0,1,5.093,1.667l-1.174,2.019a5.9,5.9,0,0,0-3.9-1.408c-1.338,0-2.277.634-2.277,1.526,0,.915,1.174,1.15,2.676,1.455,2.3.469,5.187,1.056,5.187,4.225C842.32,100.2,840.137,101.8,836.78,101.8Z" transform="translate(-706.44 -83.559)" fill="#25396f" />
                                            <path id="Path_11" data-name="Path 11" d="M890.88,101.8a8.763,8.763,0,0,1-5.68-1.9l1.291-2.112a7.911,7.911,0,0,0,4.53,1.713c1.526,0,2.418-.61,2.418-1.62,0-1.033-1.314-1.291-2.864-1.6-2.23-.446-5.023-1.009-5.023-4.014,0-1.925,1.643-3.967,5.234-3.967a8.385,8.385,0,0,1,5.093,1.667l-1.174,2.019a5.9,5.9,0,0,0-3.9-1.408c-1.338,0-2.277.634-2.277,1.526,0,.915,1.174,1.15,2.676,1.455,2.3.469,5.187,1.056,5.187,4.225C896.42,100.2,894.237,101.8,890.88,101.8Z" transform="translate(-747.842 -83.559)" fill="#25396f" />
                                        </g>
                                        <path id="Path_12" data-name="Path 12" d="M181.871,174.9v6.971H174.9v2.84h9.811V174.9Z" transform="translate(-133.923 -140.238)" fill="#9595c1" />
                                        <path id="Path_13" data-name="Path 13" d="M49.349,33.65a12.6,12.6,0,0,0-9.53-6.337,12.422,12.422,0,0,0-6.83,1.127c-.235.117-.493.235-.728.376A12.566,12.566,0,0,0,26.3,36.209h0L19.446,55.761A7.141,7.141,0,0,1,16.23,59.8c-.117.07-.258.141-.4.211a6.863,6.863,0,0,1-3.685.61,6.792,6.792,0,0,1-5.117-3.4A6.706,6.706,0,0,1,6.443,52.1a6.78,6.78,0,0,1,3.216-4.061c.141-.07.258-.141.4-.211a6.826,6.826,0,0,1,3.685-.61c.047,0,.094.023.141.023l-1.408,4.108a.532.532,0,0,0,.329.681L16.442,53.2a.507.507,0,0,0,.657-.329l3.145-8.943a.857.857,0,0,0-.047-.681.805.805,0,0,0-.54-.446l-3.31-.962a.834.834,0,0,0-.235-.047l-.305-.094v.023c-.469-.117-.939-.188-1.408-.258a12.539,12.539,0,0,0-6.854,1.127c-.258.117-.493.258-.728.376A12.559,12.559,0,0,0,.809,50.527a12.4,12.4,0,0,0,1.1,9.53,12.6,12.6,0,0,0,9.53,6.337,12.422,12.422,0,0,0,6.83-1.127c.235-.117.493-.235.728-.376a12.5,12.5,0,0,0,5.938-7.37h0l6.9-19.552V37.9a7.239,7.239,0,0,1,3.192-4.014c.117-.07.258-.141.4-.211a6.863,6.863,0,0,1,3.685-.61A6.729,6.729,0,0,1,41.6,45.645c-.141.07-.258.141-.4.211a6.91,6.91,0,0,1-3.709.61,6.669,6.669,0,0,1-1.15-.235H36.3L34.186,45.6a.422.422,0,0,0-.54.282L32,50.55a.448.448,0,0,0,.305.587l2.605.751a11.149,11.149,0,0,0,1.925.376,12.457,12.457,0,0,0,6.83-1.127h.023c.258-.117.493-.258.751-.376A12.64,12.64,0,0,0,49.349,33.65Z" transform="translate(-0.321 -27.225)" fill="#5b4e96" />
                                    </g>
                                </svg>

                            </div>
                            <h2 className="ep-modal-title">{__('Access Advanced Analytics', 'embedpress')}</h2>
                            <p className="ep-modal-subtitle">{__('Want deeper insights? Go Pro with EmbedPress.', 'embedpress')}</p>
                        </div>

                        <div className="ep-modal-body">
                            <div className="ep-pro-features-grid">
                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-analytics-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M3 3v18h18" stroke="#6C5CE7" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                                            <path d="M18 9l-5 5-4-4-4 4" stroke="#6C5CE7" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Per Embed Analytics', 'embedpress')}</h4>
                                        <p>{__('View analytics for each embedded content, including views and clicks.', 'embedpress')}</p>
                                    </div>
                                </div>

                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-geo-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="12" cy="12" r="10" stroke="#6C5CE7" strokeWidth="2" />
                                            <path d="M2 12h20" stroke="#6C5CE7" strokeWidth="2" />
                                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" stroke="#6C5CE7" strokeWidth="2" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Geo Tracking', 'embedpress')}</h4>
                                        <p>{__('See where your viewers are located with country and city analytics.', 'embedpress')}</p>
                                    </div>
                                </div>

                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-device-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2" stroke="#6C5CE7" strokeWidth="2" />
                                            <line x1="8" y1="21" x2="16" y2="21" stroke="#6C5CE7" strokeWidth="2" />
                                            <line x1="12" y1="17" x2="12" y2="21" stroke="#6C5CE7" strokeWidth="2" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Device Analytics', 'embedpress')}</h4>
                                        <p>{__('Understand what devices your visitors are using - mobile, desktop, or tablet.', 'embedpress')}</p>
                                    </div>
                                </div>

                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-referral-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" stroke="#6C5CE7" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" stroke="#6C5CE7" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Referral Tracking', 'embedpress')}</h4>
                                        <p>{__('See which pages or sites are sending traffic to your embedded content.', 'embedpress')}</p>
                                    </div>
                                </div>

                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-email-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" stroke="#6C5CE7" strokeWidth="2" />
                                            <polyline points="22,6 12,13 2,6" stroke="#6C5CE7" strokeWidth="2" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Email Reports', 'embedpress')}</h4>
                                        <p>{__('Automatically receive weekly or monthly analytics reports in your inbox.', 'embedpress')}</p>
                                    </div>
                                </div>

                                <div className="ep-pro-feature-item">
                                    <div className="ep-feature-icon ep-export-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#6C5CE7" strokeWidth="2" />
                                            <polyline points="14,2 14,8 20,8" stroke="#6C5CE7" strokeWidth="2" />
                                            <line x1="16" y1="13" x2="8" y2="13" stroke="#6C5CE7" strokeWidth="2" />
                                            <line x1="16" y1="17" x2="8" y2="17" stroke="#6C5CE7" strokeWidth="2" />
                                            <polyline points="10,9 9,9 8,9" stroke="#6C5CE7" strokeWidth="2" />
                                        </svg>
                                    </div>
                                    <div className="ep-feature-content">
                                        <h4>{__('Advanced Export', 'embedpress')}</h4>
                                       <p>{__('Export your analytics data in PDF, Excel, or CSV format for reports, analysis, and integrations.', 'embedpress')}</p>

                                    </div>
                                </div>
                            </div>

                            <div className="ep-pro-actions">
                                <button
                                    className="ep-unlock-pro-btn"
                                    onClick={handleUpgradeClick}
                                >
                                    {__('Unlock Premium Features', 'embedpress')}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
