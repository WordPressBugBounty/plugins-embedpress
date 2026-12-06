/**
 * Player & Engagement admin page (free) — upgrade panel.
 *
 * The Leads / Drop-off Heatmap / Completions dashboards are EmbedPress Pro
 * features: Pro registers its own page on the same slug (Admin_Page) with
 * its own dashboard bundle. Free shows the same header and tabs with an
 * upgrade panel in the body.
 */

import React, { useState, useEffect } from 'react';
import { __ } from '@wordpress/i18n';

const Header = () => (
    <div className="ep-cp__header">
        <div className="ep-cp__header-inner">
            <div className="ep-cp__brand">
                <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
                    <rect width="36" height="36" rx="8" fill="#5B4E96" />
                    <path d="M14 12 L14 24 L24 18 Z" fill="#fff" />
                </svg>
                <div>
                    <h1 className="ep-cp__title">{__('Player & Engagement', 'embedpress')}</h1>
                    <p className="ep-cp__subtitle">{__('Marketing & learning data captured from your videos', 'embedpress')}</p>
                </div>
            </div>
        </div>
    </div>
);

const TAB_ICONS = {
    leads: (
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3 7 9 6 9-6" />
        </svg>
    ),
    heatmap: (
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M4 20V10M9 20V5M14 20v-7M19 20v-4" />
        </svg>
    ),
    completions: (
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="m8.5 12.5 2.5 2.5 4.5-5" />
        </svg>
    ),
};

const TabBar = ({ tab, onChange }) => {
    const items = [
        { key: 'leads', label: __('Leads', 'embedpress'), hint: __('Email captures', 'embedpress') },
        { key: 'heatmap', label: __('Drop-off Heatmap', 'embedpress'), hint: __('Where viewers leave', 'embedpress') },
        { key: 'completions', label: __('Completions', 'embedpress'), hint: __('Watch-through events', 'embedpress') },
    ];
    return (
        <div className="ep-cp__tabs" role="tablist">
            {items.map((it) => {
                const active = tab === it.key;
                return (
                    <button
                        key={it.key}
                        type="button"
                        role="tab"
                        aria-selected={active}
                        className={`ep-cp__tab ${active ? 'ep-cp__tab--active' : ''}`}
                        onClick={() => onChange(it.key)}
                    >
                        <span className="ep-cp__tab-icon">{TAB_ICONS[it.key]}</span>
                        <span className="ep-cp__tab-text">
                            <span className="ep-cp__tab-label">{it.label}</span>
                            <span className="ep-cp__tab-hint">{it.hint}</span>
                        </span>
                        <span className="ep-cp__tab-pro">{__('Pro', 'embedpress')}</span>
                    </button>
                );
            })}
        </div>
    );
};

/* ---------- UPGRADE PANEL ---------- */

const UPGRADE_URL = 'https://wpdeveloper.com/in/upgrade-embedpress';

const UPGRADE_FEATURES = [
    __('Email Capture', 'embedpress'),
    __('Drop-Off Heatmap', 'embedpress'),
    __('Action Lock', 'embedpress'),
    __('Timed CTAs', 'embedpress'),
    __('Chapters', 'embedpress'),
    __('LMS Completion', 'embedpress'),
];

// Made-up figures for the locked previews. They are not the site's data:
// the Pro dashboards (and the real leads, heatmaps and completions) never
// load on the free plan.
const TEASERS = {
    leads: {
        title: __('Collect viewer emails right inside your videos', 'embedpress'),
        stats: [
            [__('Total leads', 'embedpress'), '1,284'],
            [__('Last 7 days', 'embedpress'), '146'],
            [__('Top video', 'embedpress'), 'Product Tour'],
        ],
        columns: [__('Email', 'embedpress'), __('Name', 'embedpress'), __('Video', 'embedpress'), __('Captured', 'embedpress')],
        rows: [
            ['sarah.miller@example.com', 'Sarah Miller', 'Product Tour', 'Nov 18, 2026'],
            ['rafi.hossain@example.com', 'Rafi Hossain', 'Getting Started', 'Nov 18, 2026'],
            ['lucas.silva@example.com', 'Lucas Silva', 'Pricing Explained', 'Nov 17, 2026'],
            ['nusrat.ahmed@example.com', 'Nusrat Ahmed', 'Customer Story', 'Nov 17, 2026'],
            ['daniel.rossi@example.com', 'Daniel Rossi', 'Onboarding Webinar', 'Nov 16, 2026'],
        ],
    },
    heatmap: {
        title: __('See the exact moment viewers stop watching', 'embedpress'),
        stats: [
            [__('Videos tracked', 'embedpress'), '12'],
            [__('Avg. watched', 'embedpress'), '64%'],
            [__('Biggest drop', 'embedpress'), '0:42'],
        ],
    },
    completions: {
        title: __('Know who finished your videos and lessons', 'embedpress'),
        stats: [
            [__('Completions', 'embedpress'), '892'],
            [__('Completion rate', 'embedpress'), '58%'],
            [__('Logged-in viewers', 'embedpress'), '71%'],
        ],
        columns: [__('User', 'embedpress'), __('Video', 'embedpress'), __('Watched', 'embedpress'), __('Completed', 'embedpress')],
        rows: [
            ['Ayesha Rahman', 'Lesson 3 – Your First Gallery', '13:42 / 13:58', 'Nov 18, 2026'],
            ['Sophie Dubois', 'Getting Started', '5:01 / 5:12', 'Nov 18, 2026'],
            ['Guest', 'Product Tour', '9:36 / 9:56', 'Nov 17, 2026'],
            ['Imran Karim', 'Onboarding Webinar', '43:10 / 45:10', 'Nov 17, 2026'],
            ['Maria Garcia', 'Pricing Explained', '3:58 / 4:05', 'Nov 16, 2026'],
        ],
    },
};

// Drop-off curve for the heatmap preview: share of viewers still watching.
const HEATMAP_BARS = Array.from({ length: 48 }, (_, i) => {
    const base = 100 * Math.exp(-0.022 * i);
    const bump = 14 * Math.exp(-Math.pow(i - 30, 2) / 10);
    return Math.max(8, Math.round(base + bump));
});

const TeaserPreview = ({ tab }) => {
    const t = TEASERS[tab] || TEASERS.leads;
    return (
        <>
            <div className="ep-cp__teaser-stats">
                {t.stats.map(([label, value]) => (
                    <div className="ep-cp__teaser-stat" key={label}>
                        <span className="ep-cp__teaser-stat-label">{label}</span>
                        <span className="ep-cp__teaser-stat-value">{value}</span>
                    </div>
                ))}
            </div>

            {tab === 'heatmap' ? (
                <div className="ep-cp__teaser-heatmap">
                    {HEATMAP_BARS.map((h, i) => (
                        <span key={i} style={{ height: `${h}%`, opacity: 0.35 + h / 160 }} />
                    ))}
                </div>
            ) : (
                <table className="ep-cp__teaser-table">
                    <thead>
                        <tr>{t.columns.map((c) => <th key={c}>{c}</th>)}</tr>
                    </thead>
                    <tbody>
                        {t.rows.map((row) => (
                            <tr key={row[0] + row[1]}>{row.map((cell, i) => <td key={i}>{cell}</td>)}</tr>
                        ))}
                    </tbody>
                </table>
            )}
        </>
    );
};

/**
 * Locked tab: a blurred preview of the Pro dashboard (made-up figures) with
 * the upgrade call to action on top, like the analytics page teasers.
 */
const UpgradePanel = ({ tab }) => {
    const t = TEASERS[tab] || TEASERS.leads;
    return (
        <div className="ep-cp__teaser">
            <div className="ep-cp__teaser-preview" aria-hidden="true">
                <TeaserPreview tab={tab} />
            </div>
            <div className="ep-cp__teaser-cta">
                <span className="ep-cp__teaser-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                    {__('Pro', 'embedpress')}
                </span>
                <h2 className="ep-cp__upgrade-title">{t.title}</h2>
                <p className="ep-cp__upgrade-body">{UPGRADE_FEATURES.join(' · ')}</p>
                <a href={UPGRADE_URL} target="_blank" rel="noopener noreferrer" className="ep-cp__upgrade-cta">
                    {__('Unlock Premium Features', 'embedpress')}
                </a>
            </div>
        </div>
    );
};

/* ---------- ROOT ---------- */

const CustomPlayer = () => {
    const [tab, setTab] = useState(() => {
        const u = new URLSearchParams(window.location.search);
        return u.get('tab') || 'leads';
    });

    useEffect(() => {
        const u = new URLSearchParams(window.location.search);
        u.set('tab', tab);
        window.history.replaceState(null, '', window.location.pathname + '?' + u.toString());
    }, [tab]);

    return (
        <div className="ep-cp">
            <Header />
            <TabBar tab={tab} onChange={setTab} />
            <div className="ep-cp__body">
                <div className="ep-cp__panel ep-cp__panel--teaser"><UpgradePanel tab={tab} /></div>
            </div>
        </div>
    );
};

export default CustomPlayer;
