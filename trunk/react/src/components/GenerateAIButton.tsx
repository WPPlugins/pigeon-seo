/**
 * Generate with AI button - Figma design
 * https://www.figma.com/design/IyW3OlgBHRTs8x3UaJA0Pz/Untitled?node-id=19-83
 */
import React from 'react';

const FIGMA_BUTTON_STYLE: React.CSSProperties = {
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: 6,
  padding: '6px 12px',
  fontSize: 12,
  fontWeight: 500,
  color: '#fff',
  background: 'linear-gradient(90deg, #615fff, #9810fa)',
  border: 'none',
  borderRadius: 10,
  boxShadow: '0px 1px 3px 0px rgba(0,0,0,0.1), 0px 1px 2px 0px rgba(0,0,0,0.1)',
  cursor: 'pointer',
  whiteSpace: 'nowrap',
  transition: 'opacity 0.2s ease, box-shadow 0.2s ease',
};

/** Figma sparkle icon - matches design node 19:84 */
const SparkleIconSvg = () => (
  <svg width="12" height="12" viewBox="0 0 12 12" fill="none" style={{ flexShrink: 0 }} stroke="currentColor" strokeWidth="1" strokeLinecap="round" strokeLinejoin="round">
    <path d="M4.967 7.748c-.045-.173-.135-.331-.261-.457-.126-.126-.284-.216-.457-.261L1.182 6.239a.5.5 0 0 1-.131-.09.5.5 0 0 1-.051-.15c0-.055.018-.108.051-.152a.5.5 0 0 1 .131-.09l2.067-.79c.173-.045.331-.135.457-.261.126-.126.216-.284.261-.457l.79-2.067a.5.5 0 0 1 .09-.132.5.5 0 0 1 .152-.051c.054 0 .107.018.15.051.044.033.076.079.09.132l.79 2.067c.045.173.135.331.261.457.126.126.284.216.457.261l2.067.79c.053.015.099.047.132.09.033.044.051.097.051.152 0 .054-.018.107-.051.15a.5.5 0 0 1-.132.09l-2.067.79c-.173.045-.331.135-.457.261a1.5 1.5 0 0 1-.457.261l-.79 2.067a.5.5 0 0 1-.09.132.5.5 0 0 1-.152.051.5.5 0 0 1-.15-.051.5.5 0 0 1-.09-.132l-.79-2.067z" />
    <path d="M10 1.5v2M11 2.5H9M2 8.5v1M2.5 9H1.5" />
  </svg>
);

interface GenerateAIButtonProps {
  onClick?: () => void;
  disabled?: boolean;
  loading?: boolean;
  children?: React.ReactNode;
  title?: string;
  style?: React.CSSProperties;
  className?: string;
}

export function GenerateAIButton({
  onClick,
  disabled = false,
  loading = false,
  children = 'Generate with AI',
  title = 'Generate with AI',
  style = {},
  className = '',
}: GenerateAIButtonProps) {
  const isDisabled = disabled || loading;
  return (
    <button
      type="button"
      onClick={onClick}
      disabled={isDisabled}
      title={title}
      className={`seopigeon-ai-btn seopigeon-ai-btn-figma ${className}`.trim()}
      style={{
        ...FIGMA_BUTTON_STYLE,
        opacity: isDisabled ? 0.6 : 1,
        cursor: isDisabled ? 'not-allowed' : 'pointer',
        ...style,
      }}
    >
      <SparkleIconSvg />
      {loading ? 'Generating...' : children}
    </button>
  );
}
