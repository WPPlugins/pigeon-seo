import React, { useState, useEffect } from 'react';
import { getCredits } from '../api/wpApi';

const TokenWidget = () => {
  const [credits, setCredits] = useState(null);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    loadCredits();
  }, []);

  const loadCredits = async () => {
    try {
      const data = await getCredits();
      setCredits(data);
    } catch (error) {
      console.error('Error loading credits:', error);
      setCredits({ credits: 0 });
    }
  };

  return (
    <div style={styles.container}>
      <div style={styles.balance}>
        <span style={styles.icon}>💎</span>
        <div>
          <div style={styles.label}>Credits</div>
          <div style={styles.value}>{credits?.credits ?? '...'}</div>
        </div>
      </div>
      
      <a
        href="https://seopigeon.com/pricing"
        target="_blank"
        rel="noreferrer"
        style={{ ...styles.button, textDecoration: 'none', textAlign: 'center', display: 'block' }}
      >
        Upgrade for More Tokens
      </a>
    </div>
  );
};

const styles = {
  container: {
    padding: '15px',
    background: '#2d2d3d',
    borderRadius: '8px',
  },
  balance: {
    display: 'flex',
    alignItems: 'center',
    gap: '12px',
    marginBottom: '12px',
  },
  icon: {
    fontSize: '24px',
  },
  label: {
    fontSize: '12px',
    color: '#a5a5b1',
    textTransform: 'uppercase',
  },
  value: {
    fontSize: '20px',
    fontWeight: '600',
    color: '#fff',
  },
  button: {
    width: '100%',
    padding: '10px',
    background: '#2271b1',
    color: '#fff',
    border: 'none',
    borderRadius: '4px',
    fontSize: '13px',
    fontWeight: '500',
    cursor: 'pointer',
    transition: 'background 0.2s',
  },
  buttonDisabled: {
    background: '#646970',
    cursor: 'not-allowed',
  },
};

export default TokenWidget;
