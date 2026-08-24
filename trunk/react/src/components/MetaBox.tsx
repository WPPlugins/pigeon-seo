import React, { useState, useEffect, useMemo, useRef } from 'react';
import { GenerateAIButton } from './GenerateAIButton';

const getWpData = () => {
  if (typeof window !== 'undefined' && (window as any).seopigeonMetaData) {
    return (window as any).seopigeonMetaData;
  }
  return {
    restUrl: '/wp-json/seopigeon/v1/',
    nonce: '',
    postMeta: {
      post_id: 0,
      title: '',
      description: '',
      focus_keyword: '',
      post_title: 'Sample Page',
      post_content: '',
      permalink: window.location.origin + '/sample-page',
      featured_image: '',
      og_title: '',
      og_description: '',
      og_image: '',
      twitter_title: '',
      twitter_description: '',
      twitter_image: '',
      schema_type: 'WebPage',
      robots_index: 'index',
      robots_follow: 'follow',
      canonical_url: '',
    },
    ajaxUrl: '/wp-admin/admin-ajax.php',
  };
};

function countWords(text: string): number {
  if (!text || !text.trim()) return 0;
  return text.trim().split(/\s+/).length;
}

function countParagraphs(text: string): number {
  if (!text || !text.trim()) return 0;
  return text.split(/\n\n+/).filter((p) => p.trim()).length;
}

const CheckIcon = () => (
  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
    <path d="M20 6L9 17l-5-5" />
  </svg>
);

// Insufficient Credits Modal Component
const InsufficientCreditsModal: React.FC<{ isOpen: boolean; onClose: () => void; onPurchase: () => void }> = ({ isOpen, onClose, onPurchase }) => {
  if (!isOpen) return null;
  return (
    <div style={{
      position: 'fixed',
      inset: 0,
      background: 'rgba(0,0,0,0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 99999,
    }} onClick={onClose}>
      <div style={{
        background: '#fff',
        borderRadius: '12px',
        padding: '28px',
        maxWidth: '420px',
        width: '90%',
        boxShadow: '0 20px 60px rgba(0,0,0,0.3)',
        textAlign: 'center',
      }} onClick={(e) => e.stopPropagation()}>
        <div style={{
          width: '64px',
          height: '64px',
          borderRadius: '50%',
          background: 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          margin: '0 auto 20px',
          fontSize: '32px',
        }}>💎</div>
        <h3 style={{ margin: '0 0 12px', fontSize: '20px', fontWeight: 600, color: '#1d2327' }}>
          Insufficient Tokens
        </h3>
        <p style={{ margin: '0 0 24px', fontSize: '14px', color: '#646970', lineHeight: 1.5 }}>
          You don't have enough tokens to generate AI content. Purchase more tokens to continue using AI features.
        </p>
        <div style={{ display: 'flex', gap: '12px', justifyContent: 'center' }}>
          <button
            onClick={onClose}
            style={{
              padding: '10px 20px',
              border: '1px solid #c3c4c7',
              borderRadius: '6px',
              background: '#fff',
              color: '#3c434a',
              fontSize: '14px',
              fontWeight: 500,
              cursor: 'pointer',
            }}
          >
            Cancel
          </button>
          <button
            onClick={onPurchase}
            style={{
              padding: '10px 20px',
              border: 'none',
              borderRadius: '6px',
              background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
              color: '#fff',
              fontSize: '14px',
              fontWeight: 600,
              cursor: 'pointer',
            }}
          >
            Buy Tokens
          </button>
        </div>
      </div>
    </div>
  );
};

const MetaBox: React.FC = () => {
  const wpData = getWpData();
  const { postMeta, restUrl, nonce } = wpData;

  // Modal state
  const [showCreditsModal, setShowCreditsModal] = useState(false);

  // General tab fields
  const [seoTitle, setSeoTitle] = useState(postMeta.title || '');
  const [seoDesc, setSeoDesc] = useState(postMeta.description || '');
  const [focusKeyword, setFocusKeyword] = useState(postMeta.focus_keyword || '');
  
  // Social tab fields
  const [ogTitle, setOgTitle] = useState(postMeta.og_title || '');
  const [ogDesc, setOgDesc] = useState(postMeta.og_description || '');
  const [ogImage, setOgImage] = useState(postMeta.og_image || '');
  const [twitterTitle, setTwitterTitle] = useState(postMeta.twitter_title || '');
  const [twitterDesc, setTwitterDesc] = useState(postMeta.twitter_description || '');
  const [twitterImage, setTwitterImage] = useState(postMeta.twitter_image || '');
  
  // Social sync flags - tracks if field should sync from General tab
  const [ogTitleSynced, setOgTitleSynced] = useState(!postMeta.og_title);
  const [ogDescSynced, setOgDescSynced] = useState(!postMeta.og_description);
  const [twitterTitleSynced, setTwitterTitleSynced] = useState(!postMeta.twitter_title);
  const [twitterDescSynced, setTwitterDescSynced] = useState(!postMeta.twitter_description);
  
  // Advanced tab fields
  const [schemaType, setSchemaType] = useState(postMeta.schema_type || 'WebPage');
  const [robotsIndex, setRobotsIndex] = useState(postMeta.robots_index || 'index');
  const [robotsFollow, setRobotsFollow] = useState(postMeta.robots_follow || 'follow');
  const [canonicalUrl, setCanonicalUrl] = useState(postMeta.canonical_url || '');
  
  const [activeTab, setActiveTab] = useState<'general' | 'social' | 'advanced'>('general');
  const [isSaving, setIsSaving] = useState(false);
  const [saveStatus, setSaveStatus] = useState('');
  const [isCollapsed, setIsCollapsed] = useState(false);
  const [featuredImageUrl, setFeaturedImageUrl] = useState(postMeta.featured_image || '');

  const content = postMeta.post_content || '';

  // Sync featured image from postMeta (Classic Editor or initial Block Editor load)
  useEffect(() => {
    setFeaturedImageUrl(postMeta.featured_image || '');
  }, [postMeta.featured_image]);

  // Subscribe to Block Editor featured image changes (live updates when user sets image)
  useEffect(() => {
    const wp = (window as any).wp;
    if (!wp?.data?.select || !wp?.apiFetch) return;
    const select = wp.data.select('core/editor');
    if (!select) return;

    const updateFromEditor = () => {
      const mediaId = select.getEditedPostAttribute('featured_media');
      if (mediaId) {
        wp.apiFetch({ path: `/wp/v2/media/${mediaId}` })
          .then((media: { source_url?: string }) => setFeaturedImageUrl(media?.source_url || ''))
          .catch(() => setFeaturedImageUrl(''));
      } else {
        setFeaturedImageUrl(postMeta.featured_image || '');
      }
    };

    updateFromEditor();
    const unsubscribe = wp.data.subscribe(updateFromEditor);
    return () => unsubscribe();
  }, [postMeta.featured_image]);

  // Social sync: OG title/description sync from General tab when synced flag is true
  useEffect(() => {
    if (ogTitleSynced) {
      setOgTitle(seoTitle);
    }
  }, [seoTitle, ogTitleSynced]);

  useEffect(() => {
    if (ogDescSynced) {
      setOgDesc(seoDesc);
    }
  }, [seoDesc, ogDescSynced]);

  // Social sync: Twitter/X title/description sync from OG/Social tab when synced flag is true
  useEffect(() => {
    if (twitterTitleSynced) {
      setTwitterTitle(ogTitle);
    }
  }, [ogTitle, twitterTitleSynced]);

  useEffect(() => {
    if (twitterDescSynced) {
      setTwitterDesc(ogDesc);
    }
  }, [ogDesc, twitterDescSynced]);

  // Break OG sync handlers
  const handleOgTitleChange = (value: string) => {
    setOgTitleSynced(false);
    setOgTitle(value);
  };

  const handleOgDescChange = (value: string) => {
    setOgDescSynced(false);
    setOgDesc(value);
  };

  // Break Twitter sync handlers
  const handleTwitterTitleChange = (value: string) => {
    setTwitterTitleSynced(false);
    setTwitterTitle(value);
  };

  const handleTwitterDescChange = (value: string) => {
    setTwitterDescSynced(false);
    setTwitterDesc(value);
  };

  const contentStats = useMemo(() => ({
    wordCount: countWords(content),
    paragraphs: countParagraphs(content),
    readingEase: content ? '-' : '-',
    keywordDensity: focusKeyword && content ? '-' : '-',
  }), [content, focusKeyword]);

  const seoScore = useMemo(() => {
    let score = 0;
    if (seoTitle.length >= 30 && seoTitle.length <= 60) score += 33;
    if (seoDesc.length >= 120 && seoDesc.length <= 160) score += 33;
    if (focusKeyword.trim()) score += 34;
    return Math.min(score, 100);
  }, [seoTitle, seoDesc, focusKeyword]);

  // Auto-save all meta fields
  useEffect(() => {
    if (!nonce) return;
    const timer = setTimeout(() => saveMeta(), 1000);
    return () => clearTimeout(timer);
  }, [seoTitle, seoDesc, focusKeyword, ogTitle, ogDesc, ogImage, twitterTitle, twitterDesc, twitterImage, schemaType, robotsIndex, robotsFollow, canonicalUrl]);

  const saveMeta = async () => {
    if (!nonce) return;
    setIsSaving(true);
    try {
      const response = await fetch(`${restUrl}meta/${postMeta.post_id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({
          title: seoTitle,
          description: seoDesc,
          focus_keyword: focusKeyword,
          og_title: ogTitle,
          og_description: ogDesc,
          og_image: ogImage,
          twitter_title: twitterTitle,
          twitter_description: twitterDesc,
          twitter_image: twitterImage,
          schema_type: schemaType,
          robots_index: robotsIndex,
          robots_follow: robotsFollow,
          canonical_url: canonicalUrl,
        }),
      });
      if (response.ok) {
        setSaveStatus('Saved');
        setTimeout(() => setSaveStatus(''), 2000);
      }
    } catch (error) {
      console.error('Save failed:', error);
    } finally {
      setIsSaving(false);
    }
  };

  const generateWithAI = async (type: 'title' | 'description' | 'og_title' | 'og_description' | 'twitter_title' | 'twitter_description') => {
    if (!nonce) {
      alert('AI generation requires WordPress authentication');
      return;
    }
    try {
      const response = await fetch(`${restUrl}posts/${postMeta.post_id}/generate-ai`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({ type, focus_keyword: focusKeyword }),
      });
      const data = await response.json();
      
      // Check for insufficient credits
      if (data.code === 'insufficient_credits' || (data.data && data.data.code === 'insufficient_credits')) {
        setShowCreditsModal(true);
        return;
      }
      
      const generated = data.generated ?? data.text;
      if (generated) {
        if (type === 'title') setSeoTitle(generated);
        else if (type === 'description') setSeoDesc(generated);
        else if (type === 'og_title') { setOgTitle(generated); setOgTitleSynced(false); }
        else if (type === 'og_description') { setOgDesc(generated); setOgDescSynced(false); }
        else if (type === 'twitter_title') { setTwitterTitle(generated); setTwitterTitleSynced(false); }
        else if (type === 'twitter_description') { setTwitterDesc(generated); setTwitterDescSynced(false); }
      } else if (data.error) {
        alert(data.error);
      }
    } catch (error) {
      console.error('AI generation failed:', error);
    }
  };
  
  const handlePurchaseTokens = () => {
    setShowCreditsModal(false);
    // Open the tokens modal from the parent window
    if (typeof window !== 'undefined' && (window as any).seopigeonOpenTokensModal) {
      (window as any).seopigeonOpenTokensModal();
    } else {
      // Fallback: redirect to tokens page
      window.location.href = '/wp-admin/admin.php?page=seopigeon-credits';
    }
  };

  // Image upload handlers
  const handleOgImageUpload = () => {
    const wp = (window as any).wp;
    if (!wp?.media) return;
    
    const frame = wp.media({
      title: 'Select OG Image',
      button: { text: 'Use this image' },
      multiple: false,
      library: { type: 'image' },
    });
    
    frame.on('select', () => {
      const attachment = frame.state().get('selection').first().toJSON();
      setOgImage(attachment.url);
    });
    
    frame.open();
  };

  const handleTwitterImageUpload = () => {
    const wp = (window as any).wp;
    if (!wp?.media) return;
    
    const frame = wp.media({
      title: 'Select Twitter Image',
      button: { text: 'Use this image' },
      multiple: false,
      library: { type: 'image' },
    });
    
    frame.on('select', () => {
      const attachment = frame.state().get('selection').first().toJSON();
      setTwitterImage(attachment.url);
    });
    
    frame.open();
  };

  const titleLength = seoTitle.length;
  const descLength = seoDesc.length;
  
  // Validation colors: yellow (#EAB308) for too-short, red for missing/too-long
  const getStatusColor = (status: string) => {
    if (status === 'too-short') return '#EAB308';
    return '#dc2626'; // red for missing, too-long
  };
  
  const getStatusBg = (status: string) => {
    if (status === 'too-short') return '#fef9c3';
    return '#fef2f2'; // red bg for missing, too-long
  };
  
  const getStatusBorder = (status: string) => {
    if (status === 'too-short') return '#fde047';
    return '#ffc9c9'; // red border for missing, too-long
  };

  const titleStatus = titleLength === 0 ? 'missing' : titleLength < 30 ? 'too-short' : titleLength > 60 ? 'too-long' : 'perfect';
  const descStatus = descLength === 0 ? 'missing' : descLength < 120 ? 'too-short' : descLength > 160 ? 'too-long' : 'perfect';
  
  const ogTitleLength = ogTitle.length;
  const ogDescLength = ogDesc.length;
  const ogTitleStatus = ogTitleLength === 0 ? 'missing' : ogTitleLength < 50 ? 'too-short' : ogTitleLength > 60 ? 'too-long' : 'perfect';
  const ogDescStatus = ogDescLength === 0 ? 'missing' : ogDescLength < 120 ? 'too-short' : ogDescLength > 160 ? 'too-long' : 'perfect';
  
  const twitterTitleLength = twitterTitle.length;
  const twitterDescLength = twitterDesc.length;
  const twitterTitleStatus = twitterTitleLength === 0 ? 'missing' : twitterTitleLength < 50 ? 'too-short' : twitterTitleLength > 60 ? 'too-long' : 'perfect';
  const twitterDescStatus = twitterDescLength === 0 ? 'missing' : twitterDescLength < 120 ? 'too-short' : twitterDescLength > 160 ? 'too-long' : 'perfect';
  
  const scoreLabel = seoScore >= 67 ? 'Good' : 'Needs Improvement';
  const scoreColor = seoScore >= 67 ? '#007a55' : '#e7000b';

  const styles: Record<string, React.CSSProperties> = {
    container: {
      background: '#fff',
      borderRadius: 16,
      boxShadow: '0px 1px 3px 0px rgba(0,0,0,0.08), 0px 8px 32px 0px rgba(0,0,0,0.06)',
      overflow: 'hidden',
      fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
      maxWidth: '100%',
      minWidth: 0,
    },
    header: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      padding: '12px 16px',
      borderBottom: '1.111px solid #f1f5f9',
    },
    logoWrap: {
      display: 'flex',
      alignItems: 'center',
      gap: 12,
    },
    logoIcon: {
      width: 32,
      height: 32,
    },
    logoText: {
      fontSize: 16,
      fontWeight: 500,
      color: '#0f172b',
      letterSpacing: '-0.45px',
    },
    headerActions: {
      display: 'flex',
      gap: 4,
      alignItems: 'center',
    },
    collapseBtn: {
      width: 28,
      height: 28,
      borderRadius: 10,
      border: 'none',
      background: 'transparent',
      cursor: 'pointer',
      color: '#62748e',
      padding: 6,
    },
    seoScoreRow: {
      display: 'flex',
      alignItems: 'center',
      gap: 8,
      padding: '12px 20px',
    },
    seoScoreLabel: {
      fontSize: 14,
      color: '#62748e',
      width: 68,
    },
    progressTrack: {
      flex: 1,
      height: 8,
      borderRadius: 9999,
      background: '#f1f5f9',
      overflow: 'hidden',
    },
    progressFill: {
      height: '100%',
      borderRadius: 9999,
      background: seoScore >= 67 ? 'linear-gradient(90deg, #00bc7d, #00bc7d)' : 'linear-gradient(90deg, #ff6467, #ff8904)',
      width: `${seoScore}%`,
    },
    scoreBadge: {
      padding: '4px 11px',
      borderRadius: 9999,
      fontSize: 12,
      color: scoreColor,
      background: seoScore >= 67 ? '#d0fae5' : '#fef2f2',
      border: `1.111px solid ${seoScore >= 67 ? '#a7f3d0' : '#ffe2e2'}`,
    },
    tabs: {
      display: 'flex',
      gap: 4,
      padding: 4,
      margin: '0 20px 16px',
      background: '#f8fafc',
      borderRadius: 14,
    },
    tab: {
      flex: 1,
      padding: '10px 16px',
      borderRadius: 10,
      border: 'none',
      background: 'transparent',
      cursor: 'pointer',
      fontSize: 14,
      fontWeight: 500,
      color: '#62748e',
    },
    tabActive: {
      background: '#fff',
      color: '#0f172b',
      boxShadow: '0px 1px 3px 0px rgba(0,0,0,0.1), 0px 1px 2px 0px rgba(0,0,0,0.1)',
    },
    content: {
      padding: '0 12px 16px',
      overflowY: 'auto' as const,
      maxHeight: '70vh',
    },
    section: {
      marginBottom: 20,
    },
    sectionLabel: {
      display: 'flex',
      alignItems: 'center',
      gap: 8,
      marginBottom: 12,
      fontSize: 12,
      color: '#90a1b9',
      letterSpacing: '0.6px',
      textTransform: 'uppercase',
    },
    googlePreview: {
      background: 'rgba(248,250,252,0.5)',
      border: '1.111px solid #e2e8f0',
      borderRadius: 14,
      padding: 16,
    },
    googlePreviewInner: {
      display: 'flex',
      gap: 16,
      alignItems: 'flex-start',
    },
    googlePreviewText: {
      flex: 1,
      minWidth: 0,
    },
    previewImageWrap: {
      flexShrink: 0,
      width: 120,
      height: 90,
      borderRadius: 8,
      overflow: 'hidden',
      background: '#f1f5f9',
    },
    previewImage: {
      width: '100%',
      height: '100%',
      objectFit: 'cover',
    },
    previewTitle: {
      fontSize: 18,
      fontWeight: 500,
      color: '#1a0dab',
      marginBottom: 8,
      lineHeight: 1.35,
    },
    previewUrl: {
      fontSize: 14,
      color: '#007a55',
      marginBottom: 8,
    },
    previewDesc: {
      fontSize: 14,
      color: '#45556c',
      lineHeight: 1.6,
    },
    fieldRow: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      marginBottom: 8,
      gap: 8,
      flexWrap: 'wrap' as const,
    },
    fieldLabel: {
      fontSize: 14,
      color: '#314158',
    },
    statusBadge: {
      padding: '4px 8px',
      borderRadius: 9999,
      fontSize: 12,
      color: '#007a55',
      background: '#d0fae5',
    },
    statusBadgeError: {
      color: '#e7000b',
      background: '#fef2f2',
      border: '1.111px solid #ffc9c9',
    },
    statusBadgeWarning: {
      color: '#EAB308',
      background: '#fef9c3',
      border: '1.111px solid #fde047',
    },
    inputWrap: {
      display: 'flex',
      gap: 12,
      alignItems: 'flex-start',
      marginBottom: 8,
    },
    input: {
      flex: 1,
      padding: '10px 16px',
      borderRadius: 14,
      border: '1.111px solid #e2e8f0',
      fontSize: 14,
      color: '#314158',
      background: '#fff',
    },
    textarea: {
      flex: 1,
      padding: '10px 16px',
      borderRadius: 14,
      border: '1.111px solid #e2e8f0',
      fontSize: 14,
      color: '#314158',
      background: '#fff',
      minHeight: 82,
      resize: 'vertical' as const,
    },
    generateBtn: {
      padding: '6px 12px',
      borderRadius: 10,
      border: 'none',
      background: 'linear-gradient(90deg, #615fff, #9810fa)',
      color: '#fff',
      fontSize: 11,
      fontWeight: 500,
      cursor: 'pointer',
      display: 'flex',
      alignItems: 'center',
      gap: 6,
      boxShadow: '0px 1px 3px 0px rgba(0,0,0,0.1), 0px 1px 2px 0px rgba(0,0,0,0.1)',
      whiteSpace: 'nowrap' as const,
    },
    charCounter: {
      display: 'flex',
      alignItems: 'center',
      gap: 8,
      marginBottom: 4,
    },
    charBar: {
      flex: 1,
      height: 6,
      borderRadius: 9999,
      background: '#f1f5f9',
      overflow: 'hidden',
    },
    charBarFill: {
      height: '100%',
      borderRadius: 9999,
      background: '#00bc7d',
      width: titleLength >= 60 ? '100%' : `${(titleLength / 60) * 100}%`,
    },
    charText: {
      fontSize: 12,
      color: '#90a1b9',
      whiteSpace: 'nowrap',
    },
    hintRow: {
      display: 'flex',
      alignItems: 'center',
      gap: 6,
      fontSize: 12,
      color: '#00bc7d',
      marginTop: 4,
    },
    hintError: {
      color: '#ff6467',
    },
    focusKeywordWrap: {
      background: 'rgba(254,242,242,0.5)',
      border: '1.111px solid #ffc9c9',
      borderRadius: 14,
      padding: '8px 17px',
      marginBottom: 8,
    },
    focusKeywordInput: {
      width: '100%',
      padding: '8px 12px',
      borderRadius: 10,
      border: '1.111px solid #ffc9c9',
      fontSize: 14,
      color: '#314158',
      background: '#fff',
    },
    analysisGrid: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: 12,
      marginBottom: 16,
    },
    analysisCard: {
      background: '#f8fafc',
      borderRadius: 14,
      padding: 18,
    },
    analysisLabel: {
      fontSize: 12,
      color: '#90a1b9',
      letterSpacing: '0.6px',
      textTransform: 'uppercase',
      marginBottom: 8,
    },
    analysisValue: {
      fontSize: 20,
      color: '#1d293d',
      fontWeight: 400,
    },
    analysisFooter: {
      borderTop: '1.111px solid #f1f5f9',
      paddingTop: 12,
      textAlign: 'center',
      fontSize: 12,
      color: '#90a1b9',
    },
    // Social tab styles
    socialSection: {
      marginBottom: 20,
    },
    socialSectionHeader: {
      display: 'flex',
      alignItems: 'center',
      gap: 8,
      marginBottom: 12,
      fontSize: 13,
      fontWeight: 500,
      color: '#0f172b',
    },
    socialHelper: {
      fontSize: 12,
      color: '#90a1b9',
      fontWeight: 400,
    },
    syncIndicator: {
      fontSize: 11,
      color: '#007a55',
      background: '#d0fae5',
      padding: '2px 8px',
      borderRadius: 9999,
    },
    imageUploadBlock: {
      display: 'flex',
      alignItems: 'center',
      gap: 12,
      padding: '12px 16px',
      background: '#f8fafc',
      borderRadius: 14,
      border: '1.111px solid #e2e8f0',
    },
    imageUploadLabel: {
      fontSize: 14,
      color: '#314158',
      fontWeight: 500,
    },
    imageUploadBtn: {
      padding: '8px 16px',
      borderRadius: 10,
      border: '1.111px solid #155dfc',
      background: '#fff',
      color: '#155dfc',
      fontSize: 13,
      fontWeight: 500,
      cursor: 'pointer',
      display: 'flex',
      alignItems: 'center',
      gap: 6,
    },
    imageRemoveBtn: {
      fontSize: 13,
      color: '#e7000b',
      background: 'transparent',
      border: 'none',
      cursor: 'pointer',
      textDecoration: 'underline',
    },
    imagePreview: {
      marginTop: 12,
      borderRadius: 8,
      overflow: 'hidden',
      maxWidth: '100%',
    },
    twitterBlock: {
      marginTop: 24,
      paddingTop: 24,
      borderTop: '1.111px solid #f1f5f9',
    },
    twitterHeader: {
      display: 'flex',
      alignItems: 'center',
      gap: 8,
      marginBottom: 16,
    },
    twitterCard: {
      background: '#fff',
      border: '1.111px solid #e2e8f0',
      borderRadius: 14,
      overflow: 'hidden',
    },
    twitterCardImage: {
      width: '100%',
      height: 200,
      background: '#f1f5f9',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      backgroundSize: 'cover',
      backgroundPosition: 'center',
    },
    twitterCardContent: {
      padding: 16,
    },
    twitterCardTitle: {
      fontSize: 15,
      fontWeight: 600,
      color: '#0f172b',
      marginBottom: 4,
    },
    twitterCardDesc: {
      fontSize: 14,
      color: '#62748e',
      marginBottom: 4,
    },
    twitterCardUrl: {
      fontSize: 13,
      color: '#90a1b9',
    },
    // Advanced tab styles
    select: {
      width: '100%',
      padding: '10px 16px',
      borderRadius: 14,
      border: '1.111px solid #e2e8f0',
      fontSize: 14,
      color: '#314158',
      background: '#fff',
    },
  };

  // Helper to get status badge style based on validation state
  const getStatusBadgeStyle = (status: string) => {
    if (status === 'perfect') return styles.statusBadge;
    if (status === 'too-short') return styles.statusBadgeWarning;
    return styles.statusBadgeError;
  };

  const getStatusLabel = (status: string) => {
    if (status === 'perfect') return 'Perfect';
    if (status === 'missing') return 'Missing';
    if (status === 'too-short') return 'Too Short';
    return 'Too Long';
  };

  if (isCollapsed) {
    return (
      <div style={styles.container}>
        <div style={styles.header}>
          <div style={styles.logoWrap}>
            <div style={styles.logoIcon}>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth="2">
                <circle cx="11" cy="11" r="8" />
                <path d="M21 21l-6-6" />
              </svg>
            </div>
            <span style={styles.logoText}>Pigeon SEO</span>
          </div>
          <div style={styles.headerActions}>
            {saveStatus && <span style={{ fontSize: 12, color: '#007a55' }}>{saveStatus}</span>}
            {isSaving && <span style={{ fontSize: 12, color: '#62748e' }}>Saving...</span>}
            <button
              type="button"
              style={styles.collapseBtn}
              onClick={() => setIsCollapsed(false)}
              title="Expand"
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M18 15l-6-6-6 6" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div style={styles.container}>
      <div style={styles.header}>
        <div style={styles.logoWrap}>
          <img src={`${(window as any).seopigeon_ajax?.plugin_url || ''}/assets/logo-square.svg`} alt="Pigeon SEO" style={styles.logoIcon} />
          <span style={styles.logoText}>Pigeon SEO</span>
        </div>
        <div style={styles.headerActions}>
          {saveStatus && <span style={{ fontSize: 12, color: '#007a55' }}>{saveStatus}</span>}
          {isSaving && <span style={{ fontSize: 12, color: '#62748e' }}>Saving...</span>}
          <button
            type="button"
            style={styles.collapseBtn}
            onClick={() => setIsCollapsed(true)}
            title="Collapse"
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M6 9l6 6 6-6" />
            </svg>
          </button>
        </div>
      </div>

      <div style={styles.seoScoreRow}>
        <span style={styles.seoScoreLabel}>SEO Score</span>
        <div style={styles.progressTrack}>
          <div style={styles.progressFill} />
        </div>
        <span style={styles.scoreBadge}>{scoreLabel} ({seoScore}%)</span>
      </div>

      <div style={styles.tabs}>
        {(['general', 'social', 'advanced'] as const).map((tab) => (
          <button
            key={tab}
            type="button"
            style={{ ...styles.tab, ...(activeTab === tab ? styles.tabActive : {}) }}
            onClick={() => setActiveTab(tab)}
          >
            {tab.charAt(0).toUpperCase() + tab.slice(1)}
          </button>
        ))}
      </div>

      <div style={styles.content}>
        {activeTab === 'general' && (
          <>
            <div style={styles.section}>
              <div style={styles.sectionLabel}>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#90a1b9" strokeWidth="2">
                  <rect x="3" y="3" width="18" height="18" rx="2" />
                  <path d="M3 9h18M9 21V9" />
                </svg>
                Google Preview
              </div>
              <div style={styles.googlePreview}>
                <div style={styles.googlePreviewInner}>
                  <div style={styles.googlePreviewText}>
                    <div style={styles.previewTitle}>
                      {seoTitle || postMeta.post_title || 'Sample Page'}
                    </div>
                    <div style={styles.previewUrl}>{postMeta.permalink}</div>
                    <div style={styles.previewDesc}>
                      {seoDesc || 'Enter a meta description to see how it will appear in search results.'}
                    </div>
                  </div>
                  {featuredImageUrl && (
                    <div style={styles.previewImageWrap}>
                      <img
                        src={featuredImageUrl}
                        alt=""
                        style={styles.previewImage}
                      />
                    </div>
                  )}
                </div>
              </div>
            </div>

            <div style={styles.section}>
              <div
                style={{
                  ...styles.focusKeywordWrap,
                  ...(focusKeyword.trim() ? { background: '#fff', borderColor: '#e2e8f0' } : {}),
                }}
              >
                <div style={{ marginBottom: 8, fontSize: 14, color: focusKeyword ? '#314158' : '#e7000b' }}>
                  Focus Keyword
                </div>
                <input
                  type="text"
                  value={focusKeyword}
                  onChange={(e) => setFocusKeyword(e.target.value)}
                  placeholder="Enter your main keyword phrase"
                  style={{
                    ...styles.focusKeywordInput,
                    ...(focusKeyword.trim() ? { borderColor: '#e2e8f0' } : {}),
                  }}
                />
              </div>
              {!focusKeyword.trim() && (
                <>
                  <div style={{ ...styles.hintRow, ...styles.hintError, marginBottom: 4 }}>
                    Focus keyword not set — this is required for SEO analysis.
                  </div>
                  <div style={{ ...styles.hintRow, ...styles.hintError }}>
                    <span style={{ width: 14, height: 14, display: 'flex', alignItems: 'center' }}>
                      <svg viewBox="0 0 24 24" fill="none" stroke="#fb2c36" strokeWidth="2" width={14} height={14}>
                        <circle cx="12" cy="12" r="10" />
                        <path d="M15 9l-6 6M9 9l6 6" />
                      </svg>
                    </span>
                    Focus keyword not set
                  </div>
                </>
              )}
            </div>

            <div style={styles.section}>
              <div style={styles.fieldRow}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <span style={styles.fieldLabel}>SEO Title</span>
                  <span style={getStatusBadgeStyle(titleStatus)}>
                    {getStatusLabel(titleStatus)}
                  </span>
                </div>
                <GenerateAIButton onClick={() => generateWithAI('title')} style={styles.generateBtn} />
              </div>
              <input
                type="text"
                value={seoTitle}
                onChange={(e) => setSeoTitle(e.target.value)}
                placeholder="Enter SEO title..."
                style={styles.input}
              />
              <div style={styles.charCounter}>
                <div style={styles.charBar}>
                  <div style={{ ...styles.charBarFill, width: `${Math.min((titleLength / 60) * 100, 100)}%` }} />
                </div>
                <span style={styles.charText}>{titleLength} / 60 characters (recommended)</span>
              </div>
              {titleStatus === 'perfect' && (
                <div style={styles.hintRow}>
                  <CheckIcon />
                  Title length is optimal
                </div>
              )}
            </div>

            <div style={styles.section}>
              <div style={styles.fieldRow}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <span style={styles.fieldLabel}>Meta Description</span>
                  <span style={getStatusBadgeStyle(descStatus)}>
                    {getStatusLabel(descStatus)}
                  </span>
                </div>
                <GenerateAIButton onClick={() => generateWithAI('description')} style={styles.generateBtn} />
              </div>
              <textarea
                value={seoDesc}
                onChange={(e) => setSeoDesc(e.target.value)}
                placeholder="Enter meta description..."
                style={styles.textarea}
                rows={3}
              />
              <div style={styles.charCounter}>
                <div style={styles.charBar}>
                  <div style={{ ...styles.charBarFill, width: `${Math.min((descLength / 160) * 100, 100)}%` }} />
                </div>
                <span style={styles.charText}>{descLength} / 160 characters (recommended)</span>
              </div>
              {descStatus === 'perfect' && (
                <div style={styles.hintRow}>
                  <CheckIcon />
                  Meta description length is optimal
                </div>
              )}
            </div>

            <div style={styles.section}>
              <div style={styles.sectionLabel}>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f172b" strokeWidth="2">
                  <path d="M18 20V10M12 20V4M6 20v-6" />
                </svg>
                Content Analysis
              </div>
              <div style={{ background: '#fff', border: '1.111px solid #e2e8f0', borderRadius: 14, padding: 17 }}>
                <div style={styles.analysisGrid}>
                  <div style={styles.analysisCard}>
                    <div style={styles.analysisLabel}>Word Count</div>
                    <div style={styles.analysisValue}>{contentStats.wordCount}</div>
                  </div>
                  <div style={styles.analysisCard}>
                    <div style={styles.analysisLabel}>Reading Ease</div>
                    <div style={styles.analysisValue}>{contentStats.readingEase}</div>
                  </div>
                  <div style={styles.analysisCard}>
                    <div style={styles.analysisLabel}>Keyword Density</div>
                    <div style={styles.analysisValue}>{contentStats.keywordDensity}</div>
                  </div>
                  <div style={styles.analysisCard}>
                    <div style={styles.analysisLabel}>Paragraphs</div>
                    <div style={styles.analysisValue}>{contentStats.paragraphs}</div>
                  </div>
                </div>
                <div style={styles.analysisFooter}>
                  Enter content to see readability analysis
                </div>
              </div>
            </div>
          </>
        )}

        {activeTab === 'social' && (
          <>
            {/* Open Graph Section */}
            <div style={styles.socialSection}>
              <div style={styles.socialSectionHeader}>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1877F2">
                  <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
                Facebook / Open Graph
                {ogTitleSynced && ogDescSynced && (
                  <span style={styles.syncIndicator}>Synced with General</span>
                )}
              </div>

              {/* OG Title */}
              <div style={{ marginBottom: 16 }}>
                <div style={styles.fieldRow}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span style={styles.fieldLabel}>Title</span>
                    <span style={getStatusBadgeStyle(ogTitleStatus)}>
                      {getStatusLabel(ogTitleStatus)}
                    </span>
                    {ogTitleSynced && <span style={{ fontSize: 11, color: '#007a55' }}>(synced)</span>}
                  </div>
                  <GenerateAIButton onClick={() => generateWithAI('og_title')} style={styles.generateBtn} />
                </div>
                <input
                  type="text"
                  value={ogTitle}
                  onChange={(e) => handleOgTitleChange(e.target.value)}
                  placeholder="Open Graph title"
                  style={styles.input}
                />
                <div style={styles.charCounter}>
                  <div style={styles.charBar}>
                    <div style={{ ...styles.charBarFill, width: `${Math.min((ogTitleLength / 60) * 100, 100)}%` }} />
                  </div>
                  <span style={styles.charText}>{ogTitleLength} / 60 characters</span>
                </div>
              </div>

              {/* OG Description */}
              <div style={{ marginBottom: 16 }}>
                <div style={styles.fieldRow}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span style={styles.fieldLabel}>Description</span>
                    <span style={getStatusBadgeStyle(ogDescStatus)}>
                      {getStatusLabel(ogDescStatus)}
                    </span>
                    {ogDescSynced && <span style={{ fontSize: 11, color: '#007a55' }}>(synced)</span>}
                  </div>
                  <GenerateAIButton onClick={() => generateWithAI('og_description')} style={styles.generateBtn} />
                </div>
                <textarea
                  value={ogDesc}
                  onChange={(e) => handleOgDescChange(e.target.value)}
                  placeholder="Open Graph description"
                  style={styles.textarea}
                  rows={3}
                />
                <div style={styles.charCounter}>
                  <div style={styles.charBar}>
                    <div style={{ ...styles.charBarFill, width: `${Math.min((ogDescLength / 160) * 100, 100)}%` }} />
                  </div>
                  <span style={styles.charText}>{ogDescLength} / 160 characters</span>
                </div>
              </div>

              {/* OG Image */}
              <div>
                <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                  <span style={styles.fieldLabel}>Image</span>
                </div>
                <div style={styles.imageUploadBlock}>
                  <span style={styles.imageUploadLabel}>OG Image</span>
                  <button type="button" style={styles.imageUploadBtn} onClick={handleOgImageUpload}>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                      <rect x="3" y="3" width="18" height="18" rx="2"/>
                      <circle cx="8.5" cy="8.5" r="1.5"/>
                      <path d="M21 15l-5-5L5 21"/>
                    </svg>
                    Select Image
                  </button>
                  {ogImage && (
                    <button type="button" style={styles.imageRemoveBtn} onClick={() => setOgImage('')}>
                      Remove
                    </button>
                  )}
                </div>
                {ogImage && (
                  <div style={styles.imagePreview}>
                    <img src={ogImage} alt="" style={{ width: '100%', maxHeight: 200, objectFit: 'cover', borderRadius: 8 }} />
                  </div>
                )}
              </div>
            </div>

            {/* Twitter/X Section */}
            <div style={styles.twitterBlock}>
              <div style={styles.twitterHeader}>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1d293d">
                  <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
                <span style={{ fontSize: 13, fontWeight: 500, color: '#0f172b' }}>Twitter / X Card</span>
                {twitterTitleSynced && twitterDescSynced && (
                  <span style={styles.syncIndicator}>Synced with Social</span>
                )}
              </div>

              {/* Twitter Title */}
              <div style={{ marginBottom: 16 }}>
                <div style={styles.fieldRow}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span style={styles.fieldLabel}>Title</span>
                    <span style={getStatusBadgeStyle(twitterTitleStatus)}>
                      {getStatusLabel(twitterTitleStatus)}
                    </span>
                    {twitterTitleSynced && <span style={{ fontSize: 11, color: '#007a55' }}>(synced)</span>}
                  </div>
                  <GenerateAIButton onClick={() => generateWithAI('twitter_title')} style={styles.generateBtn} />
                </div>
                <input
                  type="text"
                  value={twitterTitle}
                  onChange={(e) => handleTwitterTitleChange(e.target.value)}
                  placeholder="Twitter card title"
                  style={styles.input}
                />
                <div style={styles.charCounter}>
                  <div style={styles.charBar}>
                    <div style={{ ...styles.charBarFill, width: `${Math.min((twitterTitleLength / 60) * 100, 100)}%` }} />
                  </div>
                  <span style={styles.charText}>{twitterTitleLength} / 60 characters</span>
                </div>
              </div>

              {/* Twitter Description */}
              <div style={{ marginBottom: 16 }}>
                <div style={styles.fieldRow}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span style={styles.fieldLabel}>Description</span>
                    <span style={getStatusBadgeStyle(twitterDescStatus)}>
                      {getStatusLabel(twitterDescStatus)}
                    </span>
                    {twitterDescSynced && <span style={{ fontSize: 11, color: '#007a55' }}>(synced)</span>}
                  </div>
                  <GenerateAIButton onClick={() => generateWithAI('twitter_description')} style={styles.generateBtn} />
                </div>
                <textarea
                  value={twitterDesc}
                  onChange={(e) => handleTwitterDescChange(e.target.value)}
                  placeholder="Twitter card description"
                  style={styles.textarea}
                  rows={3}
                />
                <div style={styles.charCounter}>
                  <div style={styles.charBar}>
                    <div style={{ ...styles.charBarFill, width: `${Math.min((twitterDescLength / 160) * 100, 100)}%` }} />
                  </div>
                  <span style={styles.charText}>{twitterDescLength} / 160 characters</span>
                </div>
              </div>

              {/* Twitter Image */}
              <div style={{ marginBottom: 20 }}>
                <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                  <span style={styles.fieldLabel}>Image</span>
                </div>
                <div style={styles.imageUploadBlock}>
                  <span style={styles.imageUploadLabel}>Card Image</span>
                  <button type="button" style={styles.imageUploadBtn} onClick={handleTwitterImageUpload}>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                      <rect x="3" y="3" width="18" height="18" rx="2"/>
                      <circle cx="8.5" cy="8.5" r="1.5"/>
                      <path d="M21 15l-5-5L5 21"/>
                    </svg>
                    Select Image
                  </button>
                  {twitterImage && (
                    <button type="button" style={styles.imageRemoveBtn} onClick={() => setTwitterImage('')}>
                      Remove
                    </button>
                  )}
                </div>
                {twitterImage && (
                  <div style={styles.imagePreview}>
                    <img src={twitterImage} alt="" style={{ width: '100%', maxHeight: 200, objectFit: 'cover', borderRadius: 8 }} />
                  </div>
                )}
              </div>

              {/* Twitter Preview */}
              <div>
                <div style={{ fontSize: 11, color: '#90a1b9', textTransform: 'uppercase', letterSpacing: '0.6px', marginBottom: 8 }}>Preview</div>
                <div style={styles.twitterCard}>
                  <div style={{
                    ...styles.twitterCardImage,
                    backgroundImage: twitterImage || ogImage ? `url(${twitterImage || ogImage})` : undefined,
                  }}>
                    {!twitterImage && !ogImage && (
                      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" strokeWidth="1.5">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <path d="M21 15l-5-5L5 21"/>
                      </svg>
                    )}
                  </div>
                  <div style={styles.twitterCardContent}>
                    <div style={styles.twitterCardTitle}>
                      {twitterTitle || ogTitle || seoTitle || postMeta.post_title || 'Title'}
                    </div>
                    <div style={styles.twitterCardDesc}>
                      {twitterDesc || ogDesc || seoDesc || 'Description will appear here...'}
                    </div>
                    <div style={styles.twitterCardUrl}>
                      {new URL(postMeta.permalink || 'https://example.com').hostname}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </>
        )}

        {activeTab === 'advanced' && (
          <>
            {/* Schema Type */}
            <div style={styles.section}>
              <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                <span style={styles.fieldLabel}>Schema Type</span>
              </div>
              <select
                value={schemaType}
                onChange={(e) => setSchemaType(e.target.value)}
                style={styles.select}
              >
                <option value="WebPage">Web Page</option>
                <option value="Article">Article</option>
                <option value="BlogPosting">Blog Post</option>
                <option value="NewsArticle">News Article</option>
                <option value="Product">Product</option>
                <option value="FAQPage">FAQ Page</option>
                <option value="HowTo">How To</option>
                <option value="Recipe">Recipe</option>
                <option value="Event">Event</option>
                <option value="JobPosting">Job Posting</option>
              </select>
            </div>

            {/* Robots Settings */}
            <div style={styles.section}>
              <div style={styles.sectionLabel}>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#90a1b9" strokeWidth="2">
                  <circle cx="12" cy="12" r="10"/>
                  <path d="M12 6v6l4 2"/>
                </svg>
                Robots Meta
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12 }}>
                <div>
                  <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                    <span style={styles.fieldLabel}>Index</span>
                  </div>
                  <select
                    value={robotsIndex}
                    onChange={(e) => setRobotsIndex(e.target.value)}
                    style={styles.select}
                  >
                    <option value="index">Index (Yes)</option>
                    <option value="noindex">NoIndex (Hide)</option>
                  </select>
                </div>
                <div>
                  <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                    <span style={styles.fieldLabel}>Follow</span>
                  </div>
                  <select
                    value={robotsFollow}
                    onChange={(e) => setRobotsFollow(e.target.value)}
                    style={styles.select}
                  >
                    <option value="follow">Follow links</option>
                    <option value="nofollow">NoFollow</option>
                  </select>
                </div>
              </div>
            </div>

            {/* Canonical URL */}
            <div style={styles.section}>
              <div style={{ ...styles.fieldRow, marginBottom: 8 }}>
                <span style={styles.fieldLabel}>Canonical URL</span>
              </div>
              <input
                type="url"
                value={canonicalUrl}
                onChange={(e) => setCanonicalUrl(e.target.value)}
                placeholder="https://example.com/canonical-url"
                style={styles.input}
              />
              <div style={{ ...styles.hintRow, marginTop: 8, color: '#90a1b9' }}>
                Leave empty to use the default permalink.
              </div>
            </div>
          </>
        )}
      </div>
      
      {/* Insufficient Credits Modal */}
      <InsufficientCreditsModal 
        isOpen={showCreditsModal} 
        onClose={() => setShowCreditsModal(false)} 
        onPurchase={handlePurchaseTokens}
      />
    </div>
  );
};

export default MetaBox;
