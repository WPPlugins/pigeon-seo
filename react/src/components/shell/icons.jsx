import React from 'react';

/* Inline stroked marks — no icon library. */
const svg = (children, size = 16, strokeWidth = 1.7) => (props) => (
  <svg
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    strokeWidth={strokeWidth}
    strokeLinecap="round"
    strokeLinejoin="round"
    width={size}
    height={size}
    aria-hidden="true"
    {...props}
  >
    {children}
  </svg>
);

export const IconDashboard = svg(
  <>
    <rect x="3" y="3" width="7" height="7" rx="1.5" />
    <rect x="14" y="3" width="7" height="7" rx="1.5" />
    <rect x="3" y="14" width="7" height="7" rx="1.5" />
    <rect x="14" y="14" width="7" height="7" rx="1.5" />
  </>
);

export const IconSitemap = svg(
  <>
    <circle cx="12" cy="12" r="9" />
    <path d="M3 12h18" />
    <path d="M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18z" />
  </>
);

export const IconPostTypes = svg(
  <>
    <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
    <path d="M14 3v6h6" />
    <path d="M8 13h8M8 17h5" />
  </>
);

export const IconTaxonomies = svg(
  <>
    <path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z" />
    <path d="M7 7h.01" />
  </>
);

export const IconAi = svg(
  <>
    <path d="M12 3l1.6 5.4L19 10l-5.4 1.6L12 17l-1.6-5.4L5 10l5.4-1.6L12 3z" />
    <path d="M18 16l.7 2.3L21 19l-2.3.7L18 22l-.7-2.3L15 19l2.3-.7L18 16z" />
  </>
);

export const IconRobots = svg(
  <>
    <rect x="3" y="8" width="18" height="12" rx="2" />
    <path d="M12 4v4M8 13h.01M16 13h.01M9 17h6" />
  </>
);

export const IconBuilding = svg(
  <>
    <path d="M4 21h16M5 21V4h9v17M14 21V9h5v12" />
    <path d="M8 8h2M8 12h2M8 16h2" />
  </>
);

export const IconAudit = svg(
  <>
    <path d="M9 11l3 3 8-8" />
    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
  </>
);

export const IconRedirect = svg(
  <>
    <path d="M17 2l4 4-4 4" />
    <path d="M3 11V9a4 4 0 0 1 4-4h14" />
    <path d="M7 22l-4-4 4-4" />
    <path d="M21 13v2a4 4 0 0 1-4 4H3" />
  </>
);

export const IconGenerator = svg(
  <>
    <path d="M12 20h9" />
    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z" />
  </>
);

export const IconChevron = svg(<path d="M9 5l7 7-7 7" />, 10, 2);

export const IconLock = (props) => (
  <svg viewBox="0 0 10 12" fill="none" stroke="currentColor" strokeWidth="1.4" width="10" height="12" aria-hidden="true" {...props}>
    <rect x="1" y="5" width="8" height="6.2" rx="1.6" />
    <path d="M3 5V3.4a2 2 0 0 1 4 0V5" strokeLinecap="round" />
  </svg>
);

export const IconCheck = svg(<path d="M20 6L9 17l-5-5" />, 13, 2);

export const IconCopy = svg(
  <>
    <rect x="9" y="9" width="12" height="12" rx="2" />
    <path d="M5 15V5a2 2 0 0 1 2-2h10" />
  </>,
  13
);
