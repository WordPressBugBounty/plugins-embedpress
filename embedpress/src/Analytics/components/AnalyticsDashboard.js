import React, { useState, useEffect } from 'react';

import Header from './Header';
import Overview from './Overview';
import SplineChart from './SplineChart';
import PieChart from './PieChart';
import ProOverlay from './ProOverlay';
import { AnalyticsDataProvider } from '../services/AnalyticsDataProvider';
import { differenceInDays } from 'date-fns';
import AnalyticsSkelton from './AnalyticsSkelton';
import BrokenEmbedsTable from './BrokenEmbedsTable';
const { __ } = wp.i18n;

/**
 * Pulled off the global rather than imported from '@wordpress/hooks'.
 *
 * This bundle does not externalize WordPress packages (see vite.config.js —
 * only '@wordpress/i18n' is rewired), so an import would compile in a second,
 * private copy of the hooks registry. Pro registers its filters against
 * `window.wp.hooks`, and the two registries would never see each other.
 */
const { applyFilters } = wp.hooks;

export default function AnalyticsDashboard() {
    const [activeTabOne, setActiveTabOne] = useState('location');
    const [activeTabTwo, setActiveTabTwo] = useState('device');
    const [activeTabThree, setActiveTabThree] = useState('analytics');
    const [analyticsData, setAnalyticsData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [overviewLoading, setOverviewLoading] = useState(false);
    const [error, setError] = useState(null);
    const [dateRange, setDateRange] = useState(30);
    const [customDateRange, setCustomDateRange] = useState(null);
    const [viewType, setViewType] = useState('all');
    const [deviceSubTab, setDeviceSubTab] = useState('device');
    const [browserSubTab, setBrowserSubTab] = useState('browsers');
    const [contentTypeFilter, setContentTypeFilter] = useState('all');

    // Check if pro is active
    const isProActive = window.embedpressAnalyticsData?.isProActive || false;

    // Pro-only sections read straight from the API now; on a free install
    // <ProOverlay> replaces them with the locked placeholder instead.
    const displayAnalyticsData = analyticsData;

    useEffect(() => {
        loadAnalyticsData();
    }, [dateRange, customDateRange]);

    // Separate effect for content type filter changes - only update overview
    useEffect(() => {
        if (analyticsData) {
            loadOverviewData();
        }
    }, [contentTypeFilter]);

    const loadAnalyticsData = async () => {
        try {
            setLoading(true);
            setError(null);

            let data;
            // Prepare filters object
            const filters = {
                content_type: contentTypeFilter
            };

            // Use custom date range if available, otherwise use preset range
            if (customDateRange && customDateRange.startDate && customDateRange.endDate) {
                data = await AnalyticsDataProvider.getAllAnalyticsData(
                    dateRange,
                    customDateRange.startDate,
                    customDateRange.endDate,
                    filters
                );
            } else {
                data = await AnalyticsDataProvider.getAllAnalyticsData(dateRange, null, null, filters);
            }

            setAnalyticsData(data);
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    };

    const loadOverviewData = async () => {
        try {
            setOverviewLoading(true);

            // Prepare filters object
            const filters = {
                content_type: contentTypeFilter
            };

            let overviewData;
            // Use custom date range if available, otherwise use preset range
            if (customDateRange && customDateRange.startDate && customDateRange.endDate) {
                overviewData = await AnalyticsDataProvider.getOverviewData(
                    dateRange,
                    customDateRange.startDate,
                    customDateRange.endDate,
                    filters
                );
            } else {
                overviewData = await AnalyticsDataProvider.getOverviewData(dateRange, null, null, filters);
            }

            // Update only the overview part of analytics data
            setAnalyticsData(prevData => ({
                ...prevData,
                overview: overviewData
            }));
        } catch (error) {
            setError(error.message);
        } finally {
            setOverviewLoading(false);
        }
    };

    const handleDateRangeChange = (range) => {
        setCustomDateRange(range);

        // Convert preset labels to day ranges for fallback
        const presetRanges = {
            'Today': 1,
            'Yesterday': 1,
            'Last week': 7,
            'Last month': 30,
            'Last quarter': 90
        };

        if (presetRanges[range.label]) {
            setDateRange(presetRanges[range.label]);
        } else if (range.startDate && range.endDate) {
            // For custom ranges, calculate the difference
            const days = differenceInDays(range.endDate, range.startDate);
            setDateRange(Math.max(1, days)); // Ensure at least 1 day
        } else {
            // Fallback to 30 days if no valid range
            setDateRange(30);
        }
    };

    const handleExport = async (format) => {
        try {
            // Don't set loading state to avoid page refresh
            // Call the export API
            const response = await AnalyticsDataProvider.exportData(format, dateRange);

            if (response && response.success) {
                // Check if this is a frontend export (PDF)
                if (response.frontend_export && response.export_type === 'pdf') {
                    // Handle frontend PDF generation from HTML
                    generatePDFFromHTML(response.html_content, response.filename);
                } else if (response.download_url) {
                    // Handle backend-generated files (CSV, Excel)
                    const link = document.createElement('a');
                    link.href = response.download_url;
                    link.download = response.filename || `embedpress-analytics-${format}-${new Date().toISOString().split('T')[0]}.${format}`;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } else {
                    alert('Export failed. Please try again.');
                }
            } else {
                alert('Export failed. Please try again.');
            }
        } catch (error) {
            alert('Export failed: ' + error.message);
        }
    };

    /**
     * Print the report HTML so the browser can save it as a PDF.
     *
     * This used to open a popup, call print() and close the popup one second
     * later. The popup is opened after an await, so popup blockers could stop
     * it, and closing it while the print dialog was still open left the
     * dialog with an empty or half-rendered page, which saved as a broken
     * PDF.
     *
     * The report is printed from an iframe instead. The iframe has a real
     * A4-sized box parked off screen: Firefox lays a frame out at the
     * frame's own size, so a 0x0 or hidden iframe printed as blank or
     * squashed pages there. The iframe is removed only after the print
     * dialog closes.
     */
    const generatePDFFromHTML = (htmlContent, filename) => {
        const iframe = document.createElement('iframe');
        iframe.setAttribute('aria-hidden', 'true');
        iframe.setAttribute('tabindex', '-1');
        iframe.style.cssText = 'position:fixed;top:0;left:-10000px;width:210mm;height:297mm;border:0;';
        document.body.appendChild(iframe);

        const frameWindow = iframe.contentWindow;
        const frameDocument = frameWindow.document;
        frameDocument.open();
        frameDocument.write(htmlContent);
        frameDocument.close();

        // "Save as PDF" names the file after the document title.
        if (filename) {
            frameDocument.title = filename.replace(/\.pdf$/i, '');
        }

        let removed = false;
        const cleanup = () => {
            if (removed) return;
            removed = true;
            iframe.remove();
        };

        let printed = false;
        const print = () => {
            if (printed) return;
            printed = true;
            frameWindow.addEventListener('afterprint', () => setTimeout(cleanup, 0));
            // Safety net if afterprint never fires.
            setTimeout(cleanup, 10 * 60 * 1000);
            frameWindow.focus();
            frameWindow.print();
        };

        // Let layout and fonts settle before printing.
        const ready = frameDocument.fonts && frameDocument.fonts.ready
            ? frameDocument.fonts.ready
            : Promise.resolve();
        ready.then(() => setTimeout(print, 150), () => setTimeout(print, 150));
    };

    const handleRefreshCache = async () => {
        try {
            const response = await fetch(embedpressAnalyticsData.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'embedpress_clear_content_cache',
                    nonce: embedpressAnalyticsData.cacheNonce
                })
            });

            const result = await response.json();

            if (result.success) {
                // Reload analytics data to get fresh counts
                loadAnalyticsData();
            }
        } catch (error) {
            // Handle error silently
        }
    };

    return (
        <>

            <div className="ep-analytics-dashboard">

                {/* Heading */}
                <Header
                    onDateRangeChange={handleDateRangeChange}
                    onExport={handleExport}
                    onRefreshCache={handleRefreshCache}
                />

                {/* Loading State */}
                {loading ? (
                    <AnalyticsSkelton />
                ) : (
                    <>
                        {/* Overview Cards */}
                        <Overview
                            data={analyticsData}
                            loading={overviewLoading}
                            contentTypeFilter={contentTypeFilter}
                            onFilterChange={(type, value) => {
                                if (type === 'content_type') {
                                    setContentTypeFilter(value);
                                }
                            }}
                        />

                        {/* Graps Analytics */}
                        <div className="ep-main-graphs">
                            <div className="ep-card-wrapper views-chart">
                                <div className="graph-placeholder">
                                    <div className="ep-card-header">
                                        <div className="tab-header-wrapper">
                                            <div className="tabs">
                                                <div
                                                    className={`tab ${activeTabOne === 'location' ? 'active' : ''}`}
                                                    onClick={() => setActiveTabOne('location')}
                                                >
                                                    {__('Viewer Locations', 'embedpress')}
                                                </div>

                                                <div
                                                    className={`tab ${activeTabOne === 'time' ? 'active' : ''}`}
                                                    onClick={() => setActiveTabOne('time')}
                                                >
                                                    {__('Views Over Time', 'embedpress')}
                                                </div>
                                            </div>
                                            <select
                                                name="view"
                                                id="views"
                                                value={viewType}
                                                onChange={(e) => setViewType(e.target.value)}
                                            >
                                                <option value="all">{__('Overview', 'embedpress')}</option>
                                                <option value="views">{__('Views', 'embedpress')}</option>
                                                <option value="clicks">{__('Clicks', 'embedpress')}</option>
                                                <option value="impressions">{__('Impressions', 'embedpress')}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <ProOverlay showOverlay={!isProActive} preview={activeTabOne === 'time' ? 'chart' : 'bars'} title={activeTabOne === 'time' ? __('See how views, clicks and impressions change over time', 'embedpress') : __('See which countries your viewers come from', 'embedpress')}>
                                        {activeTabOne === 'time' && (
                                            <SplineChart
                                                data={analyticsData}
                                                loading={loading}
                                                viewType={viewType}
                                            />
                                        )}

                                        {activeTabOne === 'location' && applyFilters(
                                            'embedpress.analytics.geoMap',
                                            null,
                                            {
                                                data: analyticsData?.geoAnalytics,
                                                loading,
                                                viewType,
                                            }
                                        )}
                                    </ProOverlay>
                                </div>

                            </div>
                            <div className="ep-card-wrapper device-analytics">
                                <div className="ep-card-header">
                                    <div className="tabs">
                                        <div
                                            className={`tab ${activeTabTwo === 'device' ? 'active' : ''}`}
                                            onClick={() => setActiveTabTwo('device')}
                                        >
                                            {__('Device Analytics', 'embedpress')}
                                        </div>
                                        <div
                                            className={`tab ${activeTabTwo === 'browser' ? 'active' : ''}`}
                                            onClick={() => setActiveTabTwo('browser')}
                                        >
                                            {__('Browser Analytics', 'embedpress')}
                                        </div>
                                    </div>
                                </div>

                                <ProOverlay showOverlay={!isProActive} preview="donut" title={__('See the devices and browsers your viewers use', 'embedpress')}>
                                    <div className="pie-placeholder">
                                        {activeTabTwo === 'device' && (
                                            <>
                                                <div className='button-wrapper'>
                                                    <button
                                                        className={`ep-btn ${deviceSubTab === 'device' ? 'primary' : ''}`}
                                                        onClick={() => setDeviceSubTab('device')}
                                                    >
                                                        {__('Device', 'embedpress')}
                                                    </button>
                                                    <button
                                                        className={`ep-btn ${deviceSubTab === 'resolutions' ? 'primary' : ''}`}
                                                        onClick={() => setDeviceSubTab('resolutions')}
                                                    >
                                                        {__('Resolutions', 'embedpress')}
                                                    </button>
                                                </div>
                                                {/* Pie chart */}
                                                <PieChart
                                                    activeTab="device"
                                                    subTab={deviceSubTab}
                                                    data={analyticsData}
                                                    loading={loading}
                                                />
                                            </>
                                        )}

                                        {activeTabTwo === 'browser' && (
                                            <>
                                                <div className='button-wrapper'>
                                                    <button
                                                        className={`ep-btn ${browserSubTab === 'browsers' ? 'primary' : ''}`}
                                                        onClick={() => setBrowserSubTab('browsers')}
                                                    >
                                                        {__('Browsers', 'embedpress')}
                                                    </button>
                                                    <button
                                                        className={`ep-btn ${browserSubTab === 'os' ? 'primary' : ''}`}
                                                        onClick={() => setBrowserSubTab('os')}
                                                    >
                                                        {__('Operating Systems', 'embedpress')}
                                                    </button>
                                                    <button
                                                        className={`ep-btn ${browserSubTab === 'devices' ? 'primary' : ''}`}
                                                        onClick={() => setBrowserSubTab('devices')}
                                                    >
                                                        {__('Devices', 'embedpress')}
                                                    </button>
                                                </div>

                                                <PieChart
                                                    activeTab="browser"
                                                    subTab={browserSubTab}
                                                    data={analyticsData}
                                                    loading={loading}
                                                />
                                            </>
                                        )}
                                    </div>
                                </ProOverlay>
                            </div>
                        </div>
                        {/* Tables */}
                        <div className="ep-table-wrapper">
                            <div className="ep-card-wrapper refallal-wrapper-table">
                                <div className="ep-card-header">
                                    <h4>{__('UTM Traffic Source', 'embedpress')}</h4>
                                </div>
                                <ProOverlay showOverlay={!isProActive} preview="utm" title={__('See which sites and campaigns send you traffic', 'embedpress')}>
                                    <div className='tab-table-content-wrapper'>

                                        <div className='tab-table-content'>
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>{__('Traffic Source', 'embedpress')}</th>
                                                        <th>{__('Views', 'embedpress')}</th>
                                                        <th>{__('Clicks', 'embedpress')}</th>
                                                        <th>{__('CTR', 'embedpress')}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {displayAnalyticsData?.referralAnalytics?.data?.referrers && displayAnalyticsData.referralAnalytics.data.referrers.length > 0 ?
                                                        displayAnalyticsData.referralAnalytics.data.referrers.map((referrer, index) => (
                                                            <tr key={referrer.id || index}>
                                                                <td title={referrer.referrer_domain}>{referrer.referrer_domain}</td>
                                                                <td>{referrer.total_views?.toLocaleString() || 0}</td>
                                                                <td>{referrer.total_clicks?.toLocaleString() || 0}</td>
                                                                <td>{referrer.click_through_rate || 0}%</td>
                                                            </tr>
                                                        )) :
                                                        <tr>
                                                            <td colSpan="6" className="no-data-message">
                                                                {loading ? __('Loading referrer analytics...', 'embedpress') : __('No referrer analytics data available', 'embedpress')}
                                                            </td>
                                                        </tr>
                                                    }
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </ProOverlay>
                            </div>

                            <div className="ep-card-wrapper analytics-wrapper-table">
                                <div className="ep-card-header">
                                    <div className="tabs">
                                        <div
                                            className={`tab ${activeTabThree === 'analytics' ? 'active' : ''}`}
                                            onClick={() => setActiveTabThree('analytics')}
                                        >
                                            {__('Per Embed Analytics', 'embedpress')}
                                        </div>
                                        <div
                                            className={`tab ${activeTabThree === 'perform' ? 'active' : ''}`}
                                            onClick={() => setActiveTabThree('perform')}
                                        >
                                            {__('Top Performing Content', 'embedpress')}
                                        </div>
                                        <div
                                            className={`tab ${activeTabThree === 'broken' ? 'active' : ''}`}
                                            onClick={() => setActiveTabThree('broken')}
                                        >
                                            {__('Broken Embeds', 'embedpress')}
                                        </div>
                                    </div>
                                </div>

                                <ProOverlay showOverlay={!isProActive} preview="embeds" title={__('See views, clicks and impressions for every embed', 'embedpress')}>
                                    <div className="tab-table-content">
                                        {activeTabThree === 'analytics' && (
                                            <>
                                                <table>
                                                    <thead>
                                                        <tr>
                                                            <th>{__('Page Title', 'embedpress')}</th>
                                                            <th>{__('Source', 'embedpress')}</th>
                                                            <th>{__('Views', 'embedpress')}</th>
                                                            <th>{__('Clicks', 'embedpress')}</th>
                                                            <th>{__('Impressions', 'embedpress')}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {displayAnalyticsData?.content?.content_analytics && displayAnalyticsData.content.content_analytics.length > 0 ?
                                                            displayAnalyticsData.content.content_analytics.map((content, index) => {
                                                                return (
                                                                    <tr key={index}>
                                                                        <td>{content.title || content.content_id}</td>
                                                                        <td>{content.embed_type}</td>
                                                                        <td>{content.total_views?.toLocaleString() || 0}</td>
                                                                        <td>{content.total_clicks?.toLocaleString() || 0}</td>
                                                                        <td>{content.total_impressions?.toLocaleString() || 0}</td>
                                                                    </tr>
                                                                )
                                                            }) :
                                                            <tr>
                                                                <td colSpan="5" className="no-data-message">
                                                                    {loading ? __('Loading content analytics...', 'embedpress') : __('No content analytics data available', 'embedpress')}
                                                                </td>
                                                            </tr>
                                                        }
                                                    </tbody>
                                                </table>
                                            </>
                                        )}

                                        {activeTabThree === 'perform' && (
                                            <>
                                                <table>
                                                    <thead>
                                                        <tr>
                                                            <th>{__('Page Title', 'embedpress')}</th>
                                                            <th>{__('Source', 'embedpress')}</th>
                                                            <th>{__('Views', 'embedpress')}</th>
                                                            <th>{__('Clicks', 'embedpress')}</th>
                                                            <th>{__('CTR (%)', 'embedpress')}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {displayAnalyticsData?.content?.top_performing && displayAnalyticsData.content.top_performing.length > 0 ?
                                                            displayAnalyticsData.content.top_performing.map((content, index) => {
                                                                const ctr = content.total_views > 0 ?
                                                                    Math.round((content.total_clicks / content.total_views) * 100) : 0;
                                                                return (
                                                                    <tr key={index}>
                                                                        <td>{content.title || content.content_id}</td>
                                                                        <td>{content.embed_type}</td>
                                                                        <td>{content.total_views?.toLocaleString() || 0}</td>
                                                                        <td>{content.total_clicks?.toLocaleString() || 0}</td>
                                                                        <td>{ctr}%</td>
                                                                    </tr>
                                                                );
                                                            }) :
                                                            <tr>
                                                                <td colSpan="5" className="no-data-message">
                                                                    {loading ? __('Loading top performing data...', 'embedpress') : __('No top performing data available', 'embedpress')}
                                                                </td>
                                                            </tr>
                                                        }
                                                    </tbody>
                                                </table>
                                            </>
                                        )}

                                        {activeTabThree === 'broken' && (
                                            <BrokenEmbedsTable />
                                        )}
                                    </div>
                                </ProOverlay>
                            </div>
                        </div>
                    </>
                )}

                {/* Error State */}
                {error && (
                    <div className="ep-error-state">
                        <p>{__('Error loading analytics:', 'embedpress')} {error}</p>
                        <button onClick={loadAnalyticsData}>{__('Retry', 'embedpress')}</button>
                    </div>
                )}


            </div>

        </>
    );
}