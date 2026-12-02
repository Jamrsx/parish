import React, { useState } from 'react';
import { ActivityIndicator, Modal, Text, TouchableOpacity, View } from 'react-native';
import { Feather, Ionicons } from '@expo/vector-icons';
import DatePickerCalendar from './DatePickerCalendar';
import ServiceTimeDropdownModal from './ServiceTimeDropdownModal';
import { api, type Request } from '../library/api';
import { useBookedTimeSlots } from '../hooks/useBookedTimeSlots';
import { useFullyBookedDates } from '../hooks/useFullyBookedDates';
import { shiftCalendarMonth } from '../library/dateHelpers';
import { getDisplayTimeLabel } from '../constants/serviceTimeOptions';

interface RescheduleConflictModalProps {
  visible: boolean;
  request: Request | null;
  onClose: () => void;
  /** Called after the request was sent again with the new time */
  onDone: (message: string) => void;
}

const longServiceOf = (request: Request | null) =>
  ['marriage', 'funeral_mass'].includes((request?.service?.form_handler || '').toLowerCase());

/** Parishioner picks a new date and time for a request whose time was booked by someone else. */
const RescheduleConflictModal: React.FC<RescheduleConflictModalProps> = ({ visible, request, onClose, onDone }) => {
  const [month, setMonth] = useState(() => new Date());
  const [date, setDate] = useState('');
  const [time, setTime] = useState('');
  const [showTimes, setShowTimes] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const longService = longServiceOf(request);
  const { bookedSlots } = useBookedTimeSlots(date, request?.request_id);
  const { fullyBookedDates, loading: datesLoading } = useFullyBookedDates(month, visible);

  const reset = () => {
    setDate('');
    setTime('');
    setError(null);
    setSaving(false);
  };

  const close = () => {
    if (saving) return;
    reset();
    onClose();
  };

  const isDateDisabled = (y: number, m: number, d: number) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return new Date(y, m, d) < today;
  };

  const pickDate = (day: number) => {
    const y = month.getFullYear();
    const m = month.getMonth();
    if (isDateDisabled(y, m, day)) return;
    setDate(`${y}-${String(m + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`);
    setTime('');
    setError(null);
  };

  const submit = async () => {
    if (!request) return;
    if (!date || !time) {
      setError('Pick a new date and time.');
      return;
    }
    setSaving(true);
    setError(null);
    try {
      const res = await api.rescheduleConflict(request.request_id, date, time);
      console.log('[RescheduleConflict] Result', res);
      if (res.success) {
        reset();
        onDone(res.message || 'Your request was sent again for the new date and time.');
      } else {
        setError(res.message || 'Could not send the request again.');
      }
    } catch (err) {
      console.error('[RescheduleConflict] Failed', err);
      setError('Could not send the request again. Check your connection and try again.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={close}>
      <View className="flex-1 bg-black/50 justify-end">
        <View className="bg-white rounded-t-3xl p-4" style={{ maxHeight: '92%' }}>
          <View className="flex-row justify-between items-center mb-2 px-2">
            <Text className="text-xl font-bold text-gray-800">Pick a new time</Text>
            <TouchableOpacity onPress={close} className="p-2" accessibilityLabel="Close">
              <Feather name="x" size={22} color="#6B7280" />
            </TouchableOpacity>
          </View>
          <Text className="px-2 mb-3 text-sm text-gray-600">
            Your {request?.service?.service_type || 'service'} request goes back to the parish for approval with the
            new date and time. Your form details stay the same.
          </Text>

          <DatePickerCalendar
            selectedMonth={month}
            selectedDate={date}
            onMonthChange={(inc) => setMonth((prev) => shiftCalendarMonth(prev, inc))}
            onDateSelect={pickDate}
            isDateDisabled={isDateDisabled}
            fullyBookedDates={fullyBookedDates}
            availabilityLoading={datesLoading}
          />

          <TouchableOpacity
            disabled={!date}
            onPress={() => setShowTimes(true)}
            className={`mt-3 mx-2 flex-row items-center justify-between rounded-xl border px-4 py-3 ${
              date ? 'border-gray-300 bg-white' : 'border-gray-200 bg-gray-50'
            }`}
          >
            <View className="flex-row items-center gap-2">
              <Ionicons name="time-outline" size={18} color={date ? '#1F2937' : '#9CA3AF'} />
              <Text className={date ? 'text-gray-900 font-medium' : 'text-gray-400'}>
                {time ? getDisplayTimeLabel(time, longService) : date ? 'Choose a time' : 'Pick a date first'}
              </Text>
            </View>
            <Feather name="chevron-down" size={18} color="#6B7280" />
          </TouchableOpacity>

          {error ? <Text className="mx-2 mt-2 text-sm text-red-600">{error}</Text> : null}

          <View className="flex-row gap-3 mt-4 mx-2">
            <TouchableOpacity onPress={close} disabled={saving} className="flex-1 py-3 rounded-xl bg-gray-100">
              <Text className="text-center font-semibold text-gray-700">Cancel</Text>
            </TouchableOpacity>
            <TouchableOpacity
              onPress={submit}
              disabled={saving || !date || !time}
              className={`flex-1 py-3 rounded-xl ${saving || !date || !time ? 'bg-blue-300' : 'bg-blue-600'}`}
            >
              {saving ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <Text className="text-center font-semibold text-white">Send request</Text>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </View>

      <ServiceTimeDropdownModal
        visible={showTimes}
        selectedValue={time}
        bookedSlots={bookedSlots}
        selectedDate={date}
        longService={longService}
        onSelect={(value) => {
          setTime(value);
          setError(null);
        }}
        onClose={() => setShowTimes(false)}
      />
    </Modal>
  );
};

export default RescheduleConflictModal;
