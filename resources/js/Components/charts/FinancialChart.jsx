import { useState } from 'react';
import { formatMwk } from '../../lib/format';

function formatCompact(val) {
    const n = Number(val || 0);
    if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)}M`;
    if (n >= 1_000) return `${Math.round(n / 1_000)}K`;
    return String(Math.round(n));
}

/**
 * Interactive SVG Bar & Line/Area chart designed for financial dashboards.
 * series: [{ key: string, label: string, color: string }]
 */
export function FinancialChart({ data = [], series = [], mode = 'bar', height = 240 }) {
    const [hoverIndex, setHoverIndex] = useState(null);

    if (!data.length || !series.length) {
        return (
            <div className="flex h-60 items-center justify-center text-sm text-slate-400">
                No chart data available for this period.
            </div>
        );
    }

    const width = 640;
    const padLeft = 52;
    const padRight = 18;
    const padTop = 16;
    const padBottom = 34;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const allValues = data.flatMap((d) => series.map((s) => Number(d[s.key] || 0)));
    const rawMax = Math.max(...allValues, 0);
    const maxVal = rawMax > 0 ? rawMax * 1.15 : 1000;

    const yTicks = [0, 0.25, 0.5, 0.75, 1].map((t) => ({
        y: padTop + plotH - t * plotH,
        value: t * maxVal,
    }));

    const stepX = plotW / data.length;
    const hovered = hoverIndex !== null ? data[hoverIndex] : null;

    const buildLinePath = (key) => {
        return data
            .map((d, i) => {
                const x = padLeft + stepX * i + stepX / 2;
                const y = padTop + plotH - (Number(d[key] || 0) / maxVal) * plotH;
                return `${i === 0 ? 'M' : 'L'} ${x.toFixed(1)} ${y.toFixed(1)}`;
            })
            .join(' ');
    };

    const buildAreaPath = (key) => {
        if (!data.length) return '';
        const line = buildLinePath(key);
        const lastX = padLeft + stepX * (data.length - 1) + stepX / 2;
        const firstX = padLeft + stepX / 2;
        const baseY = padTop + plotH;
        return `${line} L ${lastX.toFixed(1)} ${baseY} L ${firstX.toFixed(1)} ${baseY} Z`;
    };

    return (
        <div className="relative select-none">
            {/* Legend */}
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-4">
                    {series.map((s) => (
                        <div key={s.key} className="flex items-center gap-1.5 text-xs font-medium text-slate-600">
                            <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: s.color }} />
                            {s.label}
                        </div>
                    ))}
                </div>
                {hovered && (
                    <div className="rounded-lg border border-slate-200 bg-slate-900 px-3 py-1.5 text-xs text-white shadow-md">
                        <span className="font-semibold text-slate-300">{hovered.full_label || hovered.label}: </span>
                        {series.map((s, idx) => (
                            <span key={s.key} className="ml-2 font-semibold tabular-nums">
                                {series.length > 1 ? `${s.label}: ` : ''}
                                {formatMwk(hovered[s.key] || 0)}
                                {idx < series.length - 1 ? ' ·' : ''}
                            </span>
                        ))}
                    </div>
                )}
            </div>

            <svg
                viewBox={`0 0 ${width} ${height}`}
                className="w-full overflow-visible"
                onMouseLeave={() => setHoverIndex(null)}
            >
                <defs>
                    {series.map((s) => (
                        <linearGradient key={s.key} id={`grad-${s.key}`} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor={s.color} stopOpacity="0.22" />
                            <stop offset="100%" stopColor={s.color} stopOpacity="0.01" />
                        </linearGradient>
                    ))}
                </defs>

                {/* Horizontal Gridlines & Y-Axis */}
                {yTicks.map((tick, idx) => (
                    <g key={idx}>
                        <line
                            x1={padLeft}
                            x2={width - padRight}
                            y1={tick.y}
                            y2={tick.y}
                            stroke="#E2E8F0"
                            strokeDasharray={idx === 0 ? undefined : '3 3'}
                            strokeWidth="1"
                        />
                        <text
                            x={padLeft - 8}
                            y={tick.y + 4}
                            textAnchor="end"
                            className="fill-slate-400 text-[11px] tabular-nums"
                        >
                            {formatCompact(tick.value)}
                        </text>
                    </g>
                ))}

                {/* Hover Band */}
                {hoverIndex !== null && (
                    <rect
                        x={padLeft + stepX * hoverIndex + 2}
                        y={padTop}
                        width={Math.max(stepX - 4, 8)}
                        height={plotH}
                        rx="6"
                        fill="#F1F5F9"
                    />
                )}

                {/* Bars Mode */}
                {mode === 'bar' &&
                    data.map((d, i) => {
                        const groupPad = Math.min(14, stepX * 0.22);
                        const availW = Math.max(stepX - groupPad * 2, 10);
                        const gap = series.length > 1 ? 4 : 0;
                        const barW = Math.max((availW - gap * (series.length - 1)) / series.length, 6);
                        const startX = padLeft + stepX * i + (stepX - (barW * series.length + gap * (series.length - 1))) / 2;

                        return (
                            <g key={i}>
                                {series.map((s, sIdx) => {
                                    const val = Number(d[s.key] || 0);
                                    const barH = Math.max((val / maxVal) * plotH, val > 0 ? 3 : 0);
                                    const x = startX + sIdx * (barW + gap);
                                    const y = padTop + plotH - barH;
                                    return (
                                        <rect
                                            key={s.key}
                                            x={x}
                                            y={y}
                                            width={barW}
                                            height={barH}
                                            rx="4"
                                            fill={s.color}
                                            opacity={hoverIndex === null || hoverIndex === i ? 1 : 0.45}
                                            className="transition-opacity duration-150"
                                        />
                                    );
                                })}
                            </g>
                        );
                    })}

                {/* Line / Area Mode */}
                {mode === 'line' &&
                    series.map((s) => (
                        <g key={s.key}>
                            <path d={buildAreaPath(s.key)} fill={`url(#grad-${s.key})`} />
                            <path
                                d={buildLinePath(s.key)}
                                fill="none"
                                stroke={s.color}
                                strokeWidth="2.5"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                            {data.map((d, i) => {
                                const x = padLeft + stepX * i + stepX / 2;
                                const y = padTop + plotH - (Number(d[s.key] || 0) / maxVal) * plotH;
                                const isActive = hoverIndex === i;
                                return (
                                    <circle
                                        key={i}
                                        cx={x}
                                        cy={y}
                                        r={isActive ? 5 : 3}
                                        fill="#FFFFFF"
                                        stroke={s.color}
                                        strokeWidth={isActive ? 3 : 2}
                                    />
                                );
                            })}
                        </g>
                    ))}

                {/* X-Axis Labels + Invisible Hit Targets */}
                {data.map((d, i) => {
                    const cx = padLeft + stepX * i + stepX / 2;
                    return (
                        <g key={i} onMouseEnter={() => setHoverIndex(i)} className="cursor-pointer">
                            <rect
                                x={padLeft + stepX * i}
                                y={padTop}
                                width={stepX}
                                height={plotH + padBottom}
                                fill="transparent"
                            />
                            <text
                                x={cx}
                                y={height - 10}
                                textAnchor="middle"
                                className={`text-[11px] ${hoverIndex === i ? 'fill-slate-900 font-semibold' : 'fill-slate-500'}`}
                            >
                                {d.label}
                            </text>
                        </g>
                    );
                })}
            </svg>
        </div>
    );
}
