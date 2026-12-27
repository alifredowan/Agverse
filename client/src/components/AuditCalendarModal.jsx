import React, { useCallback, useEffect, useRef, useState } from 'react';
import { motion } from 'framer-motion';
import { X, Calendar as CalendarIcon, Clock, CheckCircle2, User, Mail, Building, ArrowRight } from 'lucide-react';
import { track } from '../lib/analytics';

// Next working days (Mon–Fri, UAE week), starting tomorrow.
function upcomingWorkdays(count = 8) {
  const days = [];
  const cursor = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Dubai' }));
  while (days.length < count) {
    cursor.setDate(cursor.getDate() + 1);
    const weekday = cursor.getDay();
    if (weekday === 0 || weekday === 6) continue;
    const pad = (n) => String(n).padStart(2, '0');
    days.push({
      day: cursor.toLocaleDateString('en-GB', { weekday: 'short' }),
      date: cursor.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }),
      val: `${cursor.getFullYear()}-${pad(cursor.getMonth() + 1)}-${pad(cursor.getDate())}`,
    });
  }
  return days;
}

export default function AuditCalendarModal({ isOpen, onClose, content }) {
  const [selectedDate, setSelectedDate] = useState('');
  const [selectedTime, setSelectedTime] = useState('');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [farmName, setFarmName] = useState('');
  const [isBooked, setIsBooked] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [reference, setReference] = useState('');
  const [botCheck, setBotCheck] = useState('');
  const [taken, setTaken] = useState([]);

  const loadTaken = useCallback(() => {
    fetch('/api/audit-slots', { headers: { Accept: 'application/json' } })
      .then((response) => (response.ok ? response.json() : { taken: [] }))
      .then((data) => setTaken(Array.isArray(data.taken) ? data.taken : []))
      .catch(() => {});
  }, []);

  const closeRef = useRef(onClose);
  closeRef.current = onClose;

  useEffect(() => {
    if (!isOpen) return undefined;
    loadTaken();
    const onKey = (event) => { if (event.key === 'Escape') closeRef.current(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [isOpen, loadTaken]);

  const [availableDates] = useState(upcomingWorkdays);
  const availableTimes = content.times;
  const isTaken = (day, slot) => taken.includes(`${day} ${slot}`);
  const dayFull = (day) => availableTimes.every((slot) => isTaken(day, slot));
  const date = availableDates.some((slot) => slot.val === selectedDate && !dayFull(slot.val))
    ? selectedDate
    : availableDates.find((slot) => !dayFull(slot.val))?.val;
  const time = availableTimes.includes(selectedTime) && !isTaken(date, selectedTime)
    ? selectedTime
    : availableTimes.find((slot) => !isTaken(date, slot));
  const dateLabel = availableDates.find((slot) => slot.val === date);

  const handleBooking = async (e) => {
    e.preventDefault();
    if (!name || !email || !phone || !farmName || !date || !time || isSubmitting) return;
    setIsSubmitting(true);
    setError('');
    try {
      const response = await fetch('/api/audit-request', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          fullName: name,
          email,
          phone,
          farmName,
          interest: 'Discovery call',
          preferredDate: date,
          preferredTime: time,
          bot_check: botCheck,
        }),
      });
      const data = await response.json().catch(() => ({}));
      if (response.status === 409) loadTaken();
      if (!response.ok || !data.success) {
        throw new Error(data.message || "We couldn't book your call. Please try again in a moment.");
      }
      track('generate_lead', { form: 'discovery_call' });
      setReference(data.referenceId || '');
      setIsBooked(true);
    } catch (err) {
      setError(err.message || "We couldn't book your call. Please try again in a moment.");
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleReset = () => {
    setIsBooked(false);
    setName('');
    setEmail('');
    setPhone('');
    setFarmName('');
    setError('');
    setReference('');
    onClose();
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        onClick={onClose}
        className="fixed inset-0 bg-black/80 backdrop-blur-md"
      />

      <motion.div
        role="dialog"
        aria-modal="true"
        aria-labelledby="audit-calendar-title"
        initial={{ opacity: 0, scale: 0.95, y: 20 }}
        animate={{ opacity: 1, scale: 1, y: 0 }}
        exit={{ opacity: 0, scale: 0.95, y: 20 }}
        className="relative w-full max-w-xl bg-[#0B3D2E] text-white rounded-2xl p-6 sm:p-8 border border-[#8BC34A]/30 shadow-2xl z-10"
      >
        <div className="flex items-center justify-between pb-4 border-b border-white/10 mb-6">
          <div className="flex items-center gap-2">
            <CalendarIcon className="w-5 h-5 text-[#8BC34A]" />
            <h3 id="audit-calendar-title" className="font-heading font-bold text-xl text-white">
              {content.title}
            </h3>
          </div>
          <button
            type="button"
            aria-label="Close"
            onClick={onClose}
            className="p-1.5 rounded-full hover:bg-white/10 text-white/70 hover:text-white"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {isBooked ? (
          <div className="text-center py-8">
            <div className="w-14 h-14 rounded-full bg-[#8BC34A]/20 flex items-center justify-center mx-auto mb-4 text-[#8BC34A]">
              <CheckCircle2 className="w-8 h-8" />
            </div>
            <h4 className="font-heading font-bold text-2xl text-white mb-2">
              {content.confirmed}
            </h4>
            <p className="text-sm text-white/80 max-w-md mx-auto mb-6">
              {content.confirmation.replace(/\{(time|date|email)\}/g, (_, key) => ({ time, date: dateLabel ? `${dateLabel.day} ${dateLabel.date}` : date, email })[key])}
            </p>
            {reference && (
              <div className="w-fit mx-auto mb-6 px-4 py-2 rounded-lg bg-white/5 border border-white/10 font-mono text-xs text-[#8BC34A]">
                Reference: {reference}
              </div>
            )}
            <button
              onClick={handleReset}
              className="btn-primary text-xs !py-3 !px-8"
            >
              {content.done}
            </button>
          </div>
        ) : (
          <form onSubmit={handleBooking} className="space-y-6">
            {/* Date Selection */}
            <div>
              <label className="block text-xs font-semibold uppercase tracking-wider text-white/80 mb-2.5">
                {content.dateLabel}
              </label>
              <div className="grid grid-cols-4 gap-2">
                {availableDates.map((item) => (
                  <button
                    key={item.val}
                    type="button"
                    onClick={() => setSelectedDate(item.val)}
                    disabled={dayFull(item.val)}
                    aria-pressed={date === item.val}
                    className={`p-3 rounded-xl border text-center transition-all disabled:opacity-30 disabled:cursor-not-allowed ${
                      date === item.val
                        ? 'bg-[#8BC34A] text-[#0B3D2E] border-[#8BC34A] font-bold shadow-md'
                        : 'bg-white/5 border-white/10 text-white hover:bg-white/10'
                    }`}
                  >
                    <div className="text-[11px] uppercase">{item.day}</div>
                    <div className="text-sm font-semibold mt-0.5">{item.date}</div>
                  </button>
                ))}
              </div>
            </div>

            {/* Time Selection */}
            <div>
              <label className="block text-xs font-semibold uppercase tracking-wider text-white/80 mb-2.5">
                {content.timeLabel}
              </label>
              <div className="grid grid-cols-3 sm:grid-cols-5 gap-2">
                {availableTimes.map((slot) => (
                  <button
                    key={slot}
                    type="button"
                    onClick={() => setSelectedTime(slot)}
                    disabled={isTaken(date, slot)}
                    aria-pressed={time === slot}
                    title={isTaken(date, slot) ? 'Already booked' : undefined}
                    className={`py-2 px-1 rounded-lg border text-center text-xs transition-all disabled:opacity-30 disabled:line-through disabled:cursor-not-allowed ${
                      time === slot
                        ? 'bg-[#8BC34A] text-[#0B3D2E] border-[#8BC34A] font-bold'
                        : 'bg-white/5 border-white/10 text-white/80 hover:bg-white/10'
                    }`}
                  >
                    {slot}
                  </button>
                ))}
              </div>
            </div>

            {/* Attendee Details */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
              <div>
                <label className="block text-xs font-semibold text-white/80 mb-1">
                  {content.nameLabel}
                </label>
                <input
                  type="text"
                  required
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder={content.namePlaceholder}
                  className="w-full px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/15 text-white text-sm focus:outline-none focus:ring-2 focus:ring-[#8BC34A]"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-white/80 mb-1">
                  {content.emailLabel}
                </label>
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder={content.emailPlaceholder}
                  className="w-full px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/15 text-white text-sm focus:outline-none focus:ring-2 focus:ring-[#8BC34A]"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-white/80 mb-1">
                  {content.phoneLabel || 'Phone / WhatsApp *'}
                </label>
                <input
                  type="tel"
                  required
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder={content.phonePlaceholder || '+971 50 123 4567'}
                  className="w-full px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/15 text-white text-sm focus:outline-none focus:ring-2 focus:ring-[#8BC34A]"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-white/80 mb-1">
                  {content.farmLabel || 'Farm name *'}
                </label>
                <input
                  type="text"
                  required
                  value={farmName}
                  onChange={(e) => setFarmName(e.target.value)}
                  placeholder={content.farmPlaceholder || 'e.g. Liwa Date Farms'}
                  className="w-full px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/15 text-white text-sm focus:outline-none focus:ring-2 focus:ring-[#8BC34A]"
                />
              </div>
            </div>

            <input
              type="text"
              name="company_website"
              tabIndex={-1}
              autoComplete="off"
              aria-hidden="true"
              value={botCheck}
              onChange={(e) => setBotCheck(e.target.value)}
              className="absolute -left-[9999px] h-0 w-0 opacity-0"
            />

            {error && (
              <p role="alert" className="text-sm text-red-300 bg-red-500/10 border border-red-400/30 rounded-lg px-3.5 py-2.5">
                {error}
              </p>
            )}

            <div className="pt-2">
              <button
                type="submit"
                disabled={isSubmitting || !date || !time}
                className="btn-primary w-full text-sm !py-3.5 gap-2 shadow-glow-lime disabled:opacity-60 disabled:cursor-wait"
              >
                <span>{isSubmitting ? 'Booking…' : content.submitLabel}</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>
          </form>
        )}
      </motion.div>
    </div>
  );
}
