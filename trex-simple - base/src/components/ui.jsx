export function Label({ children }) {
  return <label style={{ fontSize: 13, fontWeight: 600, color: '#111' }}>{children}</label>;
}
export function Input(props) {
  return (
    <input
      {...props}
      style={{
        width: '100%', border: '1px solid #e5e7eb', borderRadius: 10,
        padding: '10px 12px', fontSize: 14, outline: 'none'
      }}
    />
  );
}
export function Textarea(props) {
  return (
    <textarea
      {...props}
      style={{
        width: '100%', border: '1px solid #e5e7eb', borderRadius: 10,
        padding: '10px 12px', fontSize: 14, minHeight: 80, outline: 'none', resize: 'vertical'
      }}
    />
  );
}
export function Row({ children }) {
  return <div style={{ display: 'grid', gap: 8 }}>{children}</div>;
}
export function Actions({ children }) {
  return <div style={{ display: 'flex', gap: 8, justifyContent: 'flex-end', marginTop: 8 }}>{children}</div>;
}
export function Button({ children, variant = 'primary', ...props }) {
  const styles = variant === 'primary'
    ? { background: '#111', color: '#fff' }
    : { background: '#f3f4f6', color: '#111' };
  return (
    <button
      {...props}
      style={{
        display: 'inline-flex', alignItems: 'center', justifyContent: 'center',
        padding: '10px 14px', borderRadius: 10, border: 0, fontWeight: 600,
        cursor: 'pointer', ...styles
      }}
    >
      {children}
    </button>
  );
}
