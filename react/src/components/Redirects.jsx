import React, { useState, useEffect, useCallback } from 'react';

const Redirects = () => {
  // State
  const [redirects, setRedirects] = useState([]);
  const [loading, setLoading] = useState(true);
  const [pagination, setPagination] = useState({
    page: 1,
    per_page: 25,
    total: 0,
    total_pages: 1
  });
  
  // Filters
  const [searchQuery, setSearchQuery] = useState('');
  const [typeFilter, setTypeFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  
  // Selection
  const [selectedIds, setSelectedIds] = useState([]);
  const [selectAll, setSelectAll] = useState(false);
  
  // Modal
  const [showModal, setShowModal] = useState(false);
  const [editingRedirect, setEditingRedirect] = useState(null);
  
  // Form
  const [formData, setFormData] = useState({
    from_url: '',
    to_url: '',
    type: '301',
    note: ''
  });
  
  // Import/Export
  const [showImportModal, setShowImportModal] = useState(false);
  const [importData, setImportData] = useState('');
  const [importResults, setImportResults] = useState(null);
  const [importFormat, setImportFormat] = useState('standard'); // 'standard' or 'yoast'
  
  // Notifications
  const [notification, setNotification] = useState(null);

  // Fetch redirects
  const fetchRedirects = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({
        page: pagination.page,
        per_page: pagination.per_page,
        ...(searchQuery && { search: searchQuery }),
        ...(typeFilter && { type: typeFilter }),
        ...(statusFilter !== '' && { status: statusFilter })
      });

      const response = await fetch(`${seopigeonData.restUrl}redirects?${params}`, {
        headers: {
          'X-WP-Nonce': seopigeonData.nonce
        }
      });
      
      const data = await response.json();
      
      if (data.success) {
        setRedirects(data.redirects);
        setPagination(prev => ({
          ...prev,
          total: data.total,
          total_pages: data.total_pages
        }));
      }
    } catch (error) {
      showNotification('Error loading redirects', 'error');
    } finally {
      setLoading(false);
    }
  }, [pagination.page, pagination.per_page, searchQuery, typeFilter, statusFilter]);

  useEffect(() => {
    fetchRedirects();
  }, [fetchRedirects]);

  // Show notification
  const showNotification = (message, type = 'success') => {
    setNotification({ message, type });
    setTimeout(() => setNotification(null), 3000);
  };

  // Handle form submit
  const handleSubmit = async (e) => {
    e.preventDefault();
    
    try {
      const url = editingRedirect 
        ? `${seopigeonData.restUrl}redirects/${editingRedirect.id}`
        : `${seopigeonData.restUrl}redirects`;
      
      const method = editingRedirect ? 'PUT' : 'POST';
      
      const response = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': seopigeonData.nonce
        },
        body: JSON.stringify(formData)
      });
      
      const data = await response.json();
      
      if (data.success) {
        showNotification(editingRedirect ? 'Redirect updated' : 'Redirect created');
        setShowModal(false);
        setEditingRedirect(null);
        setFormData({ from_url: '', to_url: '', type: '301', note: '' });
        fetchRedirects();
      } else {
        showNotification(data.message || 'Error saving redirect', 'error');
      }
    } catch (error) {
      showNotification('Error saving redirect', 'error');
    }
  };

  // Handle delete
  const handleDelete = async (id) => {
    if (!window.confirm('Are you sure you want to delete this redirect?')) return;
    
    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/${id}`, {
        method: 'DELETE',
        headers: {
          'X-WP-Nonce': seopigeonData.nonce
        }
      });
      
      const data = await response.json();
      
      if (data.success) {
        showNotification('Redirect deleted');
        fetchRedirects();
      }
    } catch (error) {
      showNotification('Error deleting redirect', 'error');
    }
  };

  // Handle edit
  const handleEdit = (redirect) => {
    setEditingRedirect(redirect);
    setFormData({
      from_url: redirect.from_url,
      to_url: redirect.to_url,
      type: redirect.type,
      note: redirect.note || ''
    });
    setShowModal(true);
  };

  // Handle toggle status
  const handleToggleStatus = async (redirect) => {
    const newStatus = !redirect.status;
    
    // Optimistically update UI
    setRedirects(prev => prev.map(r => 
      r.id === redirect.id ? { ...r, status: newStatus } : r
    ));
    
    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/${redirect.id}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': seopigeonData.nonce
        },
        body: JSON.stringify({ status: newStatus ? 1 : 0 })
      });
      
      const data = await response.json();
      
      if (data.success) {
        showNotification(newStatus ? 'Redirect enabled' : 'Redirect disabled');
      } else {
        // Revert on error
        setRedirects(prev => prev.map(r => 
          r.id === redirect.id ? { ...r, status: redirect.status } : r
        ));
        showNotification(data.message || 'Error updating redirect', 'error');
      }
    } catch (error) {
      // Revert on error
      setRedirects(prev => prev.map(r => 
        r.id === redirect.id ? { ...r, status: redirect.status } : r
      ));
      showNotification('Error updating redirect', 'error');
    }
  };

  // Handle test redirect
  const handleTestRedirect = (redirect) => {
    // Build the test URL
    const fromUrl = redirect.from_url;
    let testUrl = fromUrl;
    
    // If it's a relative URL, prepend the site URL
    if (!fromUrl.startsWith('http')) {
      const siteUrl = window.location.origin;
      testUrl = siteUrl + (fromUrl.startsWith('/') ? '' : '/') + fromUrl;
    }
    
    // Open in a new tab
    window.open(testUrl, '_blank');
  };

  // Selection handlers
  const handleSelectAll = () => {
    if (selectAll) {
      setSelectedIds([]);
    } else {
      setSelectedIds(redirects.map(r => r.id));
    }
    setSelectAll(!selectAll);
  };

  const handleSelect = (id) => {
    if (selectedIds.includes(id)) {
      setSelectedIds(selectedIds.filter(i => i !== id));
    } else {
      setSelectedIds([...selectedIds, id]);
    }
  };

  // Bulk actions
  const handleBulkAction = async (action) => {
    if (selectedIds.length === 0) {
      showNotification('No redirects selected', 'error');
      return;
    }

    if (action === 'delete' && !window.confirm(`Delete ${selectedIds.length} redirects?`)) {
      return;
    }

    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/bulk`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': seopigeonData.nonce
        },
        body: JSON.stringify({ action, ids: selectedIds })
      });
      
      const data = await response.json();
      
      if (data.success) {
        showNotification(data.message);
        setSelectedIds([]);
        setSelectAll(false);
        fetchRedirects();
      }
    } catch (error) {
      showNotification('Error performing bulk action', 'error');
    }
  };

  // Export
  const handleExport = async () => {
    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/export`, {
        headers: {
          'X-WP-Nonce': seopigeonData.nonce
        }
      });
      
      const data = await response.json();
      
      if (data.success) {
        const csv = atob(data.csv);
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `seopigeon-redirects-${new Date().toISOString().split('T')[0]}.csv`;
        link.click();
        showNotification('Redirects exported');
      }
    } catch (error) {
      showNotification('Error exporting redirects', 'error');
    }
  };

  // Import
  const handleImport = async () => {
    if (!importData.trim()) {
      showNotification('Please paste CSV data', 'error');
      return;
    }

    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/import`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': seopigeonData.nonce
        },
        body: JSON.stringify({ 
          csv: btoa(importData),
          format: importFormat 
        })
      });
      
      const data = await response.json();
      
      if (data.success) {
        setImportResults(data);
        setImportData('');
        fetchRedirects();
        if (data.errors.length === 0) {
          setTimeout(() => {
            setShowImportModal(false);
            setImportResults(null);
          }, 2000);
        }
      }
    } catch (error) {
      showNotification('Error importing redirects', 'error');
    }
  };

  // Import from Yoast directly
  const handleYoastImport = async () => {
    if (!window.confirm('Import redirects from Yoast SEO? This will fetch all redirects from Yoast SEO Premium database.')) {
      return;
    }

    try {
      const response = await fetch(`${seopigeonData.restUrl}redirects/import-yoast`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': seopigeonData.nonce
        }
      });
      
      const data = await response.json();
      
      if (data.success) {
        showNotification(`${data.imported} redirects imported from Yoast (${data.skipped} duplicates skipped)`);
        fetchRedirects();
      } else {
        showNotification(data.message || 'No Yoast redirects found', 'error');
      }
    } catch (error) {
      showNotification('Error importing from Yoast', 'error');
    }
  };

  // File import
  const handleFileImport = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = (event) => {
      setImportData(event.target.result);
    };
    reader.readAsText(file);
  };

  // Pagination
  const handlePageChange = (page) => {
    setPagination(prev => ({ ...prev, page }));
    setSelectedIds([]);
    setSelectAll(false);
  };

  // Styles
  const styles = {
    container: {
      maxWidth: '1400px',
      margin: '0 auto',
    },
    header: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '28px',
    },
    title: {
      fontSize: '26px',
      fontWeight: '700',
      color: '#1E1E2E',
      margin: 0,
    },
    subtitle: {
      fontSize: '15px',
      color: '#64748B',
      margin: '8px 0 0 0',
    },
    actions: {
      display: 'flex',
      gap: '10px',
    },
    card: {
      background: '#fff',
      borderRadius: '12px',
      border: '1px solid #F0F0F5',
      boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
      padding: '24px',
      marginBottom: '24px',
    },
    toolbar: {
      display: 'flex',
      gap: '10px',
      marginBottom: '16px',
      flexWrap: 'wrap',
      alignItems: 'center',
    },
    searchInput: {
      flex: 1,
      minWidth: '200px',
      padding: '10px 12px',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      fontSize: '13px',
      color: '#1E293B',
      outline: 'none',
      background: '#fff',
    },
    select: {
      padding: '10px 12px',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      fontSize: '13px',
      background: '#fff',
      color: '#1E293B',
      cursor: 'pointer',
    },
    button: {
      padding: '10px 18px',
      borderRadius: '6px',
      fontSize: '13px',
      fontWeight: '600',
      cursor: 'pointer',
      border: 'none',
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
    },
    buttonPrimary: {
      background: '#3B82F6',
      color: '#fff',
    },
    buttonSuccess: {
      background: '#22C55E',
      color: '#fff',
    },
    buttonDanger: {
      background: '#EF4444',
      color: '#fff',
    },
    buttonSecondary: {
      background: '#F1F5F9',
      color: '#1E293B',
      border: '1px solid #E2E8F0',
    },
    tableContainer: {
      overflowX: 'auto',
    },
    table: {
      width: '100%',
      borderCollapse: 'collapse',
      fontSize: '13px',
    },
    th: {
      textAlign: 'left',
      padding: '12px 14px',
      borderBottom: '1px solid #F0F0F5',
      fontWeight: '600',
      color: '#94A3B8',
      background: '#F8F9FB',
      fontSize: '11px',
      textTransform: 'uppercase',
      letterSpacing: '0.05em',
    },
    td: {
      padding: '12px 14px',
      borderBottom: '1px solid #F8F9FB',
      color: '#1E293B',
    },
    tr: {
      transition: 'background 0.15s',
    },
    trHover: {
      background: '#F8F9FB',
    },
    statusActive: {
      display: 'inline-flex',
      alignItems: 'center',
      padding: '3px 10px',
      borderRadius: '12px',
      fontSize: '11px',
      fontWeight: '600',
      background: '#DCFCE7',
      color: '#15803D',
    },
    statusDisabled: {
      display: 'inline-flex',
      alignItems: 'center',
      padding: '3px 10px',
      borderRadius: '12px',
      fontSize: '11px',
      fontWeight: '600',
      background: '#FEE2E2',
      color: '#DC2626',
    },
    typeBadge: {
      display: 'inline-flex',
      alignItems: 'center',
      padding: '3px 10px',
      borderRadius: '12px',
      fontSize: '11px',
      fontWeight: '600',
      background: '#EFF6FF',
      color: '#3B82F6',
    },
    actionButtons: {
      display: 'flex',
      gap: '6px',
    },
    iconButton: {
      padding: '6px 10px',
      borderRadius: '6px',
      border: '1px solid #E2E8F0',
      background: '#fff',
      cursor: 'pointer',
      fontSize: '13px',
    },
    checkbox: {
      width: '16px',
      height: '16px',
      cursor: 'pointer',
    },
    url: {
      maxWidth: '300px',
      overflow: 'hidden',
      textOverflow: 'ellipsis',
      whiteSpace: 'nowrap',
      color: '#3B82F6',
      fontSize: '13px',
    },
    modal: {
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      background: 'rgba(15,23,42,0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 100000,
    },
    modalContent: {
      background: '#fff',
      borderRadius: '12px',
      border: '1px solid #F0F0F5',
      padding: '28px',
      width: '100%',
      maxWidth: '500px',
      maxHeight: '90vh',
      overflow: 'auto',
      boxShadow: '0 20px 60px rgba(0,0,0,0.15)',
    },
    modalHeader: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '24px',
    },
    modalTitle: {
      fontSize: '18px',
      fontWeight: '700',
      color: '#1E1E2E',
      margin: 0,
    },
    closeButton: {
      background: '#F1F5F9',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      width: '32px',
      height: '32px',
      fontSize: '18px',
      cursor: 'pointer',
      color: '#64748B',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
    },
    formGroup: {
      marginBottom: '18px',
    },
    label: {
      display: 'block',
      marginBottom: '8px',
      fontWeight: '600',
      fontSize: '13px',
      color: '#1E293B',
    },
    input: {
      width: '100%',
      padding: '10px 12px',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      fontSize: '13px',
      color: '#1E293B',
      boxSizing: 'border-box',
      outline: 'none',
    },
    textarea: {
      width: '100%',
      padding: '10px 12px',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      fontSize: '13px',
      color: '#1E293B',
      minHeight: '80px',
      resize: 'vertical',
      boxSizing: 'border-box',
      outline: 'none',
    },
    radioGroup: {
      display: 'flex',
      gap: '20px',
    },
    radioLabel: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px',
      cursor: 'pointer',
      fontSize: '13px',
      color: '#1E293B',
    },
    pagination: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginTop: '20px',
      paddingTop: '20px',
      borderTop: '1px solid #F0F0F5',
    },
    pageInfo: {
      fontSize: '13px',
      color: '#94A3B8',
    },
    pageButtons: {
      display: 'flex',
      gap: '4px',
    },
    pageButton: {
      padding: '6px 12px',
      border: '1px solid #E2E8F0',
      background: '#fff',
      cursor: 'pointer',
      borderRadius: '6px',
      fontSize: '13px',
      color: '#1E293B',
    },
    pageButtonActive: {
      background: '#3B82F6',
      color: '#fff',
      borderColor: '#3B82F6',
    },
    notification: {
      position: 'fixed',
      bottom: '24px',
      right: '24px',
      padding: '12px 20px',
      borderRadius: '8px',
      color: '#fff',
      fontWeight: '500',
      fontSize: '13px',
      zIndex: 100001,
      animation: 'slideIn 0.3s ease',
      boxShadow: '0 4px 16px rgba(0,0,0,0.12)',
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
    },
    notificationSuccess: {
      background: '#22C55E',
    },
    notificationError: {
      background: '#EF4444',
    },
    emptyState: {
      textAlign: 'center',
      padding: '60px 20px',
      color: '#94A3B8',
    },
    bulkBar: {
      display: 'flex',
      alignItems: 'center',
      gap: '12px',
      padding: '12px 16px',
      background: '#EFF6FF',
      borderRadius: '8px',
      marginBottom: '16px',
      border: '1px solid #BFDBFE',
      fontSize: '13px',
      color: '#1E293B',
      fontWeight: '500',
    },
    importTextarea: {
      width: '100%',
      minHeight: '200px',
      padding: '12px',
      border: '1px solid #E2E8F0',
      borderRadius: '6px',
      fontSize: '13px',
      fontFamily: 'monospace',
      marginBottom: '16px',
      color: '#1E293B',
      outline: 'none',
    },
    fileInput: {
      marginBottom: '16px',
    },
    importResults: {
      padding: '12px 16px',
      borderRadius: '8px',
      marginBottom: '16px',
      fontSize: '13px',
    },
    importSuccess: {
      background: '#DCFCE7',
      color: '#15803D',
      border: '1px solid #BBF7D0',
    },
    importError: {
      background: '#FEE2E2',
      color: '#DC2626',
      border: '1px solid #FECACA',
    },
  };

  return (
    <div style={styles.container}>
      {notification && (
        <div style={{
          ...styles.notification,
          ...(notification.type === 'error' ? styles.notificationError : styles.notificationSuccess)
        }}>
          <span>{notification.type === 'error' ? '✕' : '✓'}</span>
          {notification.message}
        </div>
      )}

      <div style={styles.header}>
        <div>
          <h1 style={styles.title}>Redirects</h1>
          <p style={styles.subtitle}>Manage URL redirects to keep visitors and search engines on the right pages.</p>
        </div>
        <div style={styles.actions}>
          <button 
            style={{ ...styles.button, ...styles.buttonSecondary }}
            onClick={handleExport}
          >
            📥 Export CSV
          </button>
          <button 
            style={{ ...styles.button, ...styles.buttonSecondary }}
            onClick={() => setShowImportModal(true)}
          >
            📤 Import CSV
          </button>
          <button 
            style={{ ...styles.button, ...styles.buttonPrimary }}
            onClick={() => {
              setEditingRedirect(null);
              setFormData({ from_url: '', to_url: '', type: '301', note: '' });
              setShowModal(true);
            }}
          >
            + Add Redirect
          </button>
        </div>
      </div>

      <div style={styles.card}>
        <div style={styles.toolbar}>
          <input
            type="text"
            placeholder="Search by URL..."
            style={styles.searchInput}
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
          />
          <select
            style={styles.select}
            value={typeFilter}
            onChange={(e) => setTypeFilter(e.target.value)}
          >
            <option value="">All Types</option>
            <option value="301">301 Permanent</option>
            <option value="302">302 Temporary</option>
          </select>
          <select
            style={styles.select}
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
          >
            <option value="">All Status</option>
            <option value="1">Active</option>
            <option value="0">Disabled</option>
          </select>
        </div>

        {selectedIds.length > 0 && (
          <div style={styles.bulkBar}>
            <span>{selectedIds.length} selected</span>
            <button 
              style={{ ...styles.button, ...styles.buttonSuccess }}
              onClick={() => handleBulkAction('enable')}
            >
              Enable
            </button>
            <button 
              style={{ ...styles.button, ...styles.buttonSecondary }}
              onClick={() => handleBulkAction('disable')}
            >
              Disable
            </button>
            <button 
              style={{ ...styles.button, ...styles.buttonDanger }}
              onClick={() => handleBulkAction('delete')}
            >
              Delete
            </button>
          </div>
        )}

        <div style={styles.tableContainer}>
          <table style={styles.table}>
            <thead>
              <tr>
                <th style={styles.th}>
                  <input
                    type="checkbox"
                    style={styles.checkbox}
                    checked={selectAll}
                    onChange={handleSelectAll}
                  />
                </th>
                <th style={styles.th}>ID</th>
                <th style={styles.th}>From URL</th>
                <th style={styles.th}>To URL</th>
                <th style={styles.th}>Type</th>
                <th style={styles.th}>Hits</th>
                <th style={styles.th}>Status</th>
                <th style={styles.th}>Actions</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                <tr>
                  <td colSpan="8" style={{ ...styles.td, textAlign: 'center', padding: '40px' }}>
                    Loading...
                  </td>
                </tr>
              ) : redirects.length === 0 ? (
                <tr>
                  <td colSpan="8" style={styles.td}>
                    <div style={styles.emptyState}>
                      <div style={{ fontSize: 40, marginBottom: 12, opacity: 0.4 }}>↪</div>
                      <div style={{ fontSize: 15, fontWeight: 600, color: '#1E293B', marginBottom: 6 }}>No redirects found</div>
                      <div style={{ fontSize: 13, color: '#94A3B8' }}>Add your first redirect to get started</div>
                    </div>
                  </td>
                </tr>
              ) : (
                redirects.map(redirect => (
                  <tr 
                    key={redirect.id}
                    style={{
                      ...styles.tr,
                      ...(selectedIds.includes(redirect.id) ? styles.trHover : {})
                    }}
                    onMouseEnter={(e) => e.currentTarget.style.background = '#f6f7f7'}
                    onMouseLeave={(e) => e.currentTarget.style.background = 'transparent'}
                  >
                    <td style={styles.td}>
                      <input
                        type="checkbox"
                        style={styles.checkbox}
                        checked={selectedIds.includes(redirect.id)}
                        onChange={() => handleSelect(redirect.id)}
                      />
                    </td>
                    <td style={styles.td}>{redirect.id}</td>
                    <td style={styles.td}>
                      <div style={styles.url} title={redirect.from_url}>
                        {redirect.from_url}
                      </div>
                    </td>
                    <td style={styles.td}>
                      <div style={styles.url} title={redirect.to_url}>
                        {redirect.to_url}
                      </div>
                    </td>
                    <td style={styles.td}>
                      <span style={styles.typeBadge}>
                        {redirect.type === '301' ? '301 Permanent' : '302 Temporary'}
                      </span>
                    </td>
                    <td style={styles.td}>{parseInt(redirect.hits).toLocaleString()}</td>
                    <td style={styles.td}>
                      <span style={redirect.status ? styles.statusActive : styles.statusDisabled}>
                        {redirect.status ? 'Active' : 'Disabled'}
                      </span>
                    </td>
                    <td style={styles.td}>
                      <div style={styles.actionButtons}>
                        <button
                          style={styles.iconButton}
                          onClick={() => handleTestRedirect(redirect)}
                          title="Test Redirect"
                        >
                          🔗
                        </button>
                        <button
                          style={styles.iconButton}
                          onClick={() => handleEdit(redirect)}
                          title="Edit"
                        >
                          ✏️
                        </button>
                        <button
                          style={styles.iconButton}
                          onClick={() => handleToggleStatus(redirect)}
                          title={redirect.status ? 'Disable' : 'Enable'}
                        >
                          {redirect.status ? '⏸️' : '▶️'}
                        </button>
                        <button
                          style={{ ...styles.iconButton, color: '#dc3232' }}
                          onClick={() => handleDelete(redirect.id)}
                          title="Delete"
                        >
                          🗑️
                        </button>
                      </div>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

        {pagination.total_pages > 1 && (
          <div style={styles.pagination}>
            <span style={styles.pageInfo}>
              Showing {((pagination.page - 1) * pagination.per_page) + 1} - {Math.min(pagination.page * pagination.per_page, pagination.total)} of {pagination.total}
            </span>
            <div style={styles.pageButtons}>
              <button
                style={styles.pageButton}
                onClick={() => handlePageChange(pagination.page - 1)}
                disabled={pagination.page === 1}
              >
                ←
              </button>
              {Array.from({ length: pagination.total_pages }, (_, i) => i + 1).map(page => (
                <button
                  key={page}
                  style={{
                    ...styles.pageButton,
                    ...(page === pagination.page ? styles.pageButtonActive : {})
                  }}
                  onClick={() => handlePageChange(page)}
                >
                  {page}
                </button>
              ))}
              <button
                style={styles.pageButton}
                onClick={() => handlePageChange(pagination.page + 1)}
                disabled={pagination.page === pagination.total_pages}
              >
                →
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Add/Edit Modal */}
      {showModal && (
        <div style={styles.modal} onClick={(e) => e.target === e.currentTarget && setShowModal(false)}>
          <div style={styles.modalContent}>
            <div style={styles.modalHeader}>
              <h2 style={styles.modalTitle}>
                {editingRedirect ? 'Edit Redirect' : 'Add Redirect'}
              </h2>
              <button style={styles.closeButton} onClick={() => setShowModal(false)}>×</button>
            </div>
            
            <form onSubmit={handleSubmit}>
              <div style={styles.formGroup}>
                <label style={styles.label}>From URL *</label>
                <input
                  type="text"
                  style={styles.input}
                  value={formData.from_url}
                  onChange={(e) => setFormData({ ...formData, from_url: e.target.value })}
                  placeholder="/old-page or https://example.com/old-page"
                  required
                />
              </div>

              <div style={styles.formGroup}>
                <label style={styles.label}>To URL *</label>
                <input
                  type="text"
                  style={styles.input}
                  value={formData.to_url}
                  onChange={(e) => setFormData({ ...formData, to_url: e.target.value })}
                  placeholder="/new-page or https://example.com/new-page"
                  required
                />
              </div>

              <div style={styles.formGroup}>
                <label style={styles.label}>Type</label>
                <div style={styles.radioGroup}>
                  <label style={styles.radioLabel}>
                    <input
                      type="radio"
                      name="type"
                      value="301"
                      checked={formData.type === '301'}
                      onChange={(e) => setFormData({ ...formData, type: e.target.value })}
                    />
                    301 Permanent
                  </label>
                  <label style={styles.radioLabel}>
                    <input
                      type="radio"
                      name="type"
                      value="302"
                      checked={formData.type === '302'}
                      onChange={(e) => setFormData({ ...formData, type: e.target.value })}
                    />
                    302 Temporary
                  </label>
                </div>
              </div>

              <div style={styles.formGroup}>
                <label style={styles.label}>Note (optional)</label>
                <textarea
                  style={styles.textarea}
                  value={formData.note}
                  onChange={(e) => setFormData({ ...formData, note: e.target.value })}
                  placeholder="Why was this redirect created?"
                />
              </div>

              <div style={{ display: 'flex', gap: '12px', justifyContent: 'flex-end' }}>
                <button
                  type="button"
                  style={{ ...styles.button, ...styles.buttonSecondary }}
                  onClick={() => setShowModal(false)}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  style={{ ...styles.button, ...styles.buttonPrimary }}
                >
                  {editingRedirect ? 'Save Changes' : 'Add Redirect'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Import Modal */}
      {showImportModal && (
        <div style={styles.modal} onClick={(e) => e.target === e.currentTarget && setShowImportModal(false)}>
          <div style={{ ...styles.modalContent, maxWidth: '600px' }}>
            <div style={styles.modalHeader}>
              <h2 style={styles.modalTitle}>Import Redirects</h2>
              <button style={styles.closeButton} onClick={() => setShowImportModal(false)}>×</button>
            </div>

            {/* Import Format Selector */}
            <div style={{ marginBottom: '16px' }}>
              <label style={{ ...styles.label, marginBottom: '8px' }}>Import Format</label>
              <div style={styles.radioGroup}>
                <label style={styles.radioLabel}>
                  <input
                    type="radio"
                    name="importFormat"
                    value="standard"
                    checked={importFormat === 'standard'}
                    onChange={(e) => setImportFormat(e.target.value)}
                  />
                  Standard (Pigeon SEO)
                </label>
                <label style={styles.radioLabel}>
                  <input
                    type="radio"
                    name="importFormat"
                    value="yoast"
                    checked={importFormat === 'yoast'}
                    onChange={(e) => setImportFormat(e.target.value)}
                  />
                  Yoast SEO
                </label>
              </div>
            </div>

            <div style={{ marginBottom: '16px' }}>
              <p style={{ fontSize: '14px', color: '#666' }}>
                {importFormat === 'yoast' 
                  ? 'Upload a CSV file or paste CSV data from Yoast SEO. Format: Origin, Target, Type (301/302), Format'
                  : 'Upload a CSV file or paste CSV data below. Format: From URL, To URL, Type (301/302), Status (Active/Disabled), Hits, Note'
                }
              </p>
            </div>

            <input
              type="file"
              accept=".csv"
              onChange={handleFileImport}
              style={styles.fileInput}
            />

            <textarea
              style={styles.importTextarea}
              value={importData}
              onChange={(e) => setImportData(e.target.value)}
              placeholder={
                importFormat === 'yoast'
                  ? "Origin,Target,Type,Format\n/old-page/,/new-page/,301,plain\n/another-old/,/another-new/,302,plain"
                  : "From URL,To URL,Type,Status,Hits,Note\n/old-page,/new-page,301,Active,0,Moved to new page\n/another-old,/another-new,302,Disabled,0,Temp redirect"
              }
            />

            {importResults && (
              <div style={{
                ...styles.importResults,
                ...(importResults.errors.length > 0 ? styles.importError : styles.importSuccess)
              }}>
                <strong>Imported: {importResults.imported}</strong>
                {importResults.skipped > 0 && <div>Skipped (duplicates): {importResults.skipped}</div>}
                {importResults.errors.length > 0 && (
                  <div style={{ marginTop: '8px' }}>
                    <strong>Errors:</strong>
                    <ul style={{ margin: '8px 0 0 20px' }}>
                      {importResults.errors.map((err, i) => (
                        <li key={i}>{err}</li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            )}

            <div style={{ display: 'flex', gap: '12px', justifyContent: 'flex-end' }}>
              <button
                style={{ ...styles.button, ...styles.buttonSecondary }}
                onClick={() => setShowImportModal(false)}
              >
                Cancel
              </button>
              <button
                style={{ ...styles.button, ...styles.buttonSuccess }}
                onClick={handleImport}
                disabled={!importData.trim()}
              >
                Import
              </button>
            </div>
          </div>
        </div>
      )}

      <style>{`
        @keyframes slideIn {
          from {
            transform: translateX(100%);
            opacity: 0;
          }
          to {
            transform: translateX(0);
            opacity: 1;
          }
        }
      `}</style>
    </div>
  );
};

export default Redirects;